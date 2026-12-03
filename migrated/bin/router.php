<?php
/**
 * Router for the PHP built-in web server (replaces Apache + mod_rewrite + PassEnv).
 *
 *   php -S 127.0.0.1:8083 -t app/webroot bin/router.php     (or: composer serve)
 */

declare(strict_types=1);

require __DIR__ . '/env.php';

$root    = dirname(__DIR__);
$webroot = $root . '/app/webroot';

medcare_load_env($root . '/.env');
medcare_select_app_db();

// PHP 8.1+ makes mysqli throw exceptions by default. LegacyDb.php (via dshafik/php7-mysql-shim)
// expects ext/mysql behaviour: return false and let mysql_error() report. Keep that contract.
mysqli_report(MYSQLI_REPORT_OFF);

// Serve existing static files (css/js/img) directly, like the RewriteCond !-f rule.
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if ($path !== '/' && is_file($webroot . $path)) {
    return false;
}

// Everything else goes to the CakePHP front controller, like `RewriteRule ^ index.php`.
// CakeRequest derives the base URL from PHP_SELF, so make it look like /index.php was requested.
$_SERVER['SCRIPT_NAME']     = '/index.php';
$_SERVER['PHP_SELF']        = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $webroot . '/index.php';

chdir($webroot);
require $webroot . '/index.php';
