<?php

declare(strict_types=1);

use MedCare\Config\App;
use MedCare\Config\Env;

require dirname(__DIR__) . '/vendor/autoload.php';

Env::load(dirname(__DIR__) . '/.env');
Env::selectAppDatabase();

date_default_timezone_set(App::TIMEZONE);
error_reporting(E_ALL);
