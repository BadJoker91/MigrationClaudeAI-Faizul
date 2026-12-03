<?php

declare(strict_types=1);

namespace MedCare\Support;

/**
 * PCI DSS helpers: never keep more than the last 4 digits of a card number.
 */
final class Pci
{
    public static function last4(string $cardInput): string
    {
        $digits = preg_replace('/\D+/', '', $cardInput) ?? '';

        return strlen($digits) >= 4 ? substr($digits, -4) : '';
    }

    /** Replaces anything that looks like a 13-19 digit PAN (spaces/dashes allowed) with its last 4 digits. */
    public static function maskPan(string $text): string
    {
        return preg_replace_callback(
            '/\b\d(?:[ -]?\d){12,18}\b/',
            static fn (array $m): string => '[REDACTED_PAN:' . self::last4($m[0]) . ']',
            $text
        ) ?? $text;
    }
}
