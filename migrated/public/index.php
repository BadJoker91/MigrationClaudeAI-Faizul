<?php

declare(strict_types=1);

/**
 * MedCare CRM front controller (replaces CakePHP app/webroot/index.php).
 * Also works as the router script for `php -S 127.0.0.1:8083 -t public public/index.php`.
 */

use MedCare\Application;
use MedCare\Http\Request;

if (PHP_SAPI === 'cli-server') {
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    if (is_string($path) && $path !== '/' && is_file(__DIR__ . $path)) {
        return false; // let the built-in server serve static files
    }
}

$root     = dirname(__DIR__);
$autoload = $root . '/vendor/autoload.php';
if (!is_file($autoload)) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "Dependencies missing: run `composer install` in {$root}.\n";
    exit(1);
}
require $autoload;

Application::boot($root)->handle(Request::fromGlobals())->send();
