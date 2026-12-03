<?php
/**
 * MedCare CRM helper commands, wired up as Composer scripts in composer.json.
 *
 *   php bin/medcare.php prepare    create storage/logs
 *   php bin/medcare.php db:check   test the app DB connection from .env (DB_NAME_MIGRATED, else DB_NAME)
 *   php bin/medcare.php lint       php -l every PHP file in src, public, templates, tests and bin
 */

declare(strict_types=1);

use MedCare\Config\Env;
use MedCare\Database\ConnectionFactory;

const MEDCARE_ROOT = __DIR__ . '/..';

$command = $argv[1] ?? 'help';

try {
    exit(match ($command) {
        'prepare'  => cmd_prepare(),
        'db:check' => cmd_db_check(),
        'lint'     => cmd_lint(),
        default    => cmd_help(),
    });
} catch (Throwable $e) {
    fwrite(STDERR, '[medcare] ERROR: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

function cmd_help(): int
{
    echo <<<TXT
    Usage: composer <script>
      composer prepare     create storage/logs
      composer db:check    test the DB connection configured in .env
      composer serve       run the app on http://127.0.0.1:8083
      composer lint        php -l all PHP files
      composer analyse     PHPStan level 6 over src/
      composer test        PHPUnit (Unit + Integration)
      composer check       validate --strict + lint + analyse + test

    TXT;
    return 0;
}

function cmd_prepare(): int
{
    $path = MEDCARE_ROOT . '/storage/logs';
    if (!is_dir($path) && !mkdir($path, 0775, true) && !is_dir($path)) {
        throw new RuntimeException("Cannot create $path");
    }
    echo '[medcare] storage/logs ready.' . PHP_EOL;
    return 0;
}

function cmd_db_check(): int
{
    $autoload = MEDCARE_ROOT . '/vendor/autoload.php';
    if (!is_file($autoload)) {
        throw new RuntimeException('Run `composer install` first.');
    }
    require $autoload;

    Env::load(MEDCARE_ROOT . '/.env');
    Env::selectAppDatabase();

    $pdo = ConnectionFactory::fromEnv();
    $row = $pdo->query('SELECT VERSION() AS v, DATABASE() AS d, CURRENT_USER() AS u')->fetch();

    $hasUsers = $pdo->query(
        "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'users'"
    )->fetchColumn();
    $users = (int) $hasUsers > 0
        ? (string) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn()
        : 'no users table';

    printf(
        "[medcare] OK  server=%s  db=%s  user=%s  users=%s\n",
        $row['v'] ?? '?',
        $row['d'] ?? '?',
        $row['u'] ?? '?',
        $users
    );
    return 0;
}

function cmd_lint(): int
{
    $failed = 0;
    $count  = 0;

    foreach (['src', 'public', 'templates', 'tests', 'bin'] as $dir) {
        $path = MEDCARE_ROOT . '/' . $dir;
        if (!is_dir($path)) {
            continue;
        }

        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if (!$file instanceof SplFileInfo || $file->getExtension() !== 'php') {
                continue;
            }

            $count++;
            $output = [];
            exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file->getPathname()) . ' 2>&1', $output, $code);
            if ($code !== 0) {
                $failed++;
                fwrite(STDERR, implode(PHP_EOL, $output) . PHP_EOL);
            }
        }
    }

    printf("[medcare] lint: %d file(s) checked, %d with errors\n", $count, $failed);
    return $failed === 0 ? 0 : 1;
}
