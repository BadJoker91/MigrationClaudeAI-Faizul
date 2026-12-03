<?php

declare(strict_types=1);

namespace MedCare\Config;

/**
 * Application constants (were define()s in the legacy app/Config/bootstrap.php).
 */
final class App
{
    public const NAME     = 'MedCare CRM';
    public const VERSION  = '5.7.2-php8'; // Product version, not the PHP version.
    public const TAX_RATE = 0.09;         // 9% GST
    public const TIMEZONE = 'Asia/Singapore';

    public static function rootDir(): string
    {
        return dirname(__DIR__, 2);
    }

    public static function logDir(): string
    {
        return self::rootDir() . '/storage/logs';
    }

    public static function templateDir(): string
    {
        return self::rootDir() . '/templates';
    }

    public static function debug(): bool
    {
        return Env::get('APP_DEBUG') === '1';
    }
}
