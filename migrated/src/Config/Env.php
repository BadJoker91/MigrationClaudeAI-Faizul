<?php

declare(strict_types=1);

namespace MedCare\Config;

/**
 * Minimal .env loader (replaces Docker's env_file + Apache PassEnv).
 *
 * Variables already present in the real environment win, so
 * `DB_NAME=other composer serve` still overrides the file.
 */
final class Env
{
    public static function load(string $file): void
    {
        if (!is_file($file)) {
            return;
        }

        $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            if (str_starts_with($line, 'export ')) {
                $line = substr($line, 7);
            }

            $pos = strpos($line, '=');
            if ($pos === false) {
                continue;
            }

            $key   = trim(substr($line, 0, $pos));
            $value = trim(substr($line, $pos + 1));
            if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && $value[-1] === $value[0]) {
                $value = substr($value, 1, -1);
            }

            if ($key === '' || getenv($key) !== false) {
                continue;
            }

            self::set($key, $value);
        }
    }

    public static function get(string $key, string $default = ''): string
    {
        $value = getenv($key);

        return ($value === false || $value === '') ? $default : $value;
    }

    public static function set(string $key, string $value): void
    {
        putenv($key . '=' . $value);
        $_ENV[$key]    = $value;
        $_SERVER[$key] = $value;
    }

    /** The PHP 8 app uses DB_NAME_MIGRATED (medcare_php8_XX) when set, otherwise DB_NAME. */
    public static function selectAppDatabase(): void
    {
        $migrated = self::get('DB_NAME_MIGRATED');
        if ($migrated === '') {
            return;
        }

        self::set('DB_NAME', $migrated);
    }
}
