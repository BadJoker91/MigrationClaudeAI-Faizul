<?php

declare(strict_types=1);

namespace MedCare\Database;

use PDO;
use RuntimeException;

/**
 * Runs the multi-statement .sql files in database/ over PDO (no `mariadb` CLI needed).
 */
final class SqlScript
{
    public static function runFile(PDO $pdo, string $file): void
    {
        $sql = file_get_contents($file);
        if ($sql === false) {
            throw new RuntimeException("Cannot read $file");
        }

        foreach (self::split($sql) as $statement) {
            $pdo->exec($statement);
        }
    }

    /**
     * Splits SQL on `;`, ignoring semicolons inside quotes and dropping -- / # / block comments.
     *
     * @return list<string>
     */
    public static function split(string $sql): array
    {
        $statements = [];
        $buffer     = '';
        $quote      = null;
        $length     = strlen($sql);

        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];
            $next = $i + 1 < $length ? $sql[$i + 1] : '';

            if ($quote !== null) {
                $buffer .= $char;
                if ($char === '\\' && $next !== '') {
                    $buffer .= $next;
                    $i++;
                } elseif ($char === $quote) {
                    if ($next === $quote) {
                        $buffer .= $next;
                        $i++;
                    } else {
                        $quote = null;
                    }
                }
                continue;
            }

            if ($char === "'" || $char === '"' || $char === '`') {
                $quote   = $char;
                $buffer .= $char;
                continue;
            }

            if ($char === '#' || ($char === '-' && $next === '-')) {
                $end = strpos($sql, "\n", $i);
                if ($end === false) {
                    break;
                }
                $i       = $end;
                $buffer .= "\n";
                continue;
            }

            if ($char === '/' && $next === '*') {
                $end = strpos($sql, '*/', $i + 2);
                if ($end === false) {
                    break;
                }
                $i = $end + 1;
                continue;
            }

            if ($char === ';') {
                if (trim($buffer) !== '') {
                    $statements[] = trim($buffer);
                }
                $buffer = '';
                continue;
            }

            $buffer .= $char;
        }

        if (trim($buffer) !== '') {
            $statements[] = trim($buffer);
        }

        return $statements;
    }
}
