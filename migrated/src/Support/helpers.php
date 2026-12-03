<?php

declare(strict_types=1);

/**
 * Template helpers (loaded by Composer "files" autoload).
 */

if (!function_exists('e')) {
    /** HTML-escape any scalar for output in templates. */
    function e(mixed $value): string
    {
        if ($value === null || is_array($value) || is_object($value)) {
            return '';
        }

        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('money')) {
    /** Format a DECIMAL column (PDO returns strings) or float as 0.00. */
    function money(mixed $value): string
    {
        return number_format(is_numeric($value) ? (float) $value : 0.0, 2);
    }
}
