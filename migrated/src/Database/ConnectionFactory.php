<?php

declare(strict_types=1);

namespace MedCare\Database;

use MedCare\Config\Env;
use PDO;

/**
 * PDO connections built from .env (DB_HOST, DB_PORT, DB_USER, DB_PASS, DB_NAME).
 * Replaces the removed mysql_* extension used by the legacy app/Lib/LegacyDb.php.
 */
final class ConnectionFactory
{
    private static ?PDO $shared = null;

    /** Connection for the app: DB_NAME (already switched to DB_NAME_MIGRATED by Env::selectAppDatabase()). */
    public static function shared(): PDO
    {
        return self::$shared ??= self::fromEnv();
    }

    public static function reset(): void
    {
        self::$shared = null;
    }

    /**
     * @param string|null $database null = DB_NAME, '' = no default database (server-level connection)
     */
    public static function fromEnv(?string $database = null, ?string $user = null, ?string $password = null): PDO
    {
        $host     = Env::get('DB_HOST', '127.0.0.1');
        $port     = (int) Env::get('DB_PORT', '3306');
        $database ??= Env::get('DB_NAME');

        $dsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $host, $port);
        if ($database !== '') {
            $dsn .= ';dbname=' . $database;
        }

        return self::create(
            $dsn,
            $user ?? Env::get('DB_USER'),
            $password ?? Env::get('DB_PASS')
        );
    }

    public static function create(string $dsn, string $user, string $password): PDO
    {
        return new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT            => (int) Env::get('DB_TIMEOUT', '30'),
        ]);
    }
}
