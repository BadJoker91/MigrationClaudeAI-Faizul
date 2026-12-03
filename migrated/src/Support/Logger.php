<?php

declare(strict_types=1);

namespace MedCare\Support;

/**
 * Application logger (replaces legacy log_crm_event()).
 * Redacts PII / PCI fields before anything touches disk.
 */
final class Logger
{
    private const REDACT_KEYS = [
        'national_id', 'email', 'phone', 'password', 'password_hash', 'address', 'clinical_notes', 'cvv', 'cvc', 'dob',
    ];

    private const CARD_KEYS = ['card_number', 'card_input', 'card', 'pan'];

    public function __construct(private readonly string $file)
    {
    }

    /** @param array<array-key, mixed> $context */
    public function info(string $message, array $context = []): void
    {
        $this->log('info', $message, $context);
    }

    /** @param array<array-key, mixed> $context */
    public function warning(string $message, array $context = []): void
    {
        $this->log('warn', $message, $context);
    }

    /** @param array<array-key, mixed> $context */
    public function error(string $message, array $context = []): void
    {
        $this->log('error', $message, $context);
    }

    /** @param array<array-key, mixed> $context */
    public function log(string $level, string $message, array $context = []): void
    {
        $json = json_encode(
            self::redact($context),
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR
        );

        $line = sprintf(
            "[%s] [%s] %s %s\n",
            date('Y-m-d H:i:s'),
            strtoupper($level),
            Pci::maskPan($message),
            $json === false ? '{}' : $json
        );

        $dir = dirname($this->file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        if (@file_put_contents($this->file, $line, FILE_APPEND | LOCK_EX) === false) {
            error_log('[medcare] cannot write ' . $this->file);
        }
    }

    /**
     * @param array<array-key, mixed> $context
     * @return array<array-key, mixed>
     */
    public static function redact(array $context): array
    {
        foreach ($context as $key => $value) {
            $name = strtolower((string) $key);

            if (in_array($name, self::REDACT_KEYS, true)) {
                $context[$key] = '[REDACTED]';
            } elseif (in_array($name, self::CARD_KEYS, true)) {
                $last4         = is_scalar($value) ? Pci::last4((string) $value) : '';
                $context[$key] = $last4 === '' ? '' : '****' . $last4;
            } elseif (is_array($value)) {
                $context[$key] = self::redact($value);
            } elseif (is_string($value)) {
                $context[$key] = Pci::maskPan($value);
            }
        }

        return $context;
    }
}
