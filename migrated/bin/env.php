<?php
/**
 * Minimal .env loader for running MedCare CRM without Docker.
 *
 * Docker (env_file + Apache PassEnv) used to inject DB_* variables. When the app runs under
 * `composer serve` (PHP built-in server) or the `composer db:*` scripts, this file puts the
 * values from .env into getenv()/$_ENV/$_SERVER instead. Variables already set in the real
 * environment win, so `DB_NAME=other composer serve` still works.
 */

declare(strict_types=1);

function medcare_load_env(string $file): void
{
    if (!is_file($file)) {
        return;
    }

    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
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

        putenv($key . '=' . $value);
        $_ENV[$key]    = $value;
        $_SERVER[$key] = $value;
    }
}

/**
 * Same rule as docker-compose's php83-target service: the PHP 8 app uses DB_NAME_MIGRATED.
 * Set MEDCARE_DB=legacy (see `composer serve:legacy-db`) to point it at the legacy DB instead.
 */
function medcare_select_app_db(): void
{
    $migrated = getenv('DB_NAME_MIGRATED');
    if (getenv('MEDCARE_DB') === 'legacy' || $migrated === false || $migrated === '') {
        return;
    }

    putenv('DB_NAME=' . $migrated);
    $_ENV['DB_NAME']    = $migrated;
    $_SERVER['DB_NAME'] = $migrated;
}
