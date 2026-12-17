<?php

/**
 * Project defaults — literal array only (Runway-safe).
 *
 * Copy to config.php (composer create-project does this for you).
 * Secrets and deploy-specific values belong in .env (see .env.example).
 *
 * Do NOT put $_ENV expressions here: `runway config:set` rewrites this
 * file as static literals and would bake resolved secrets into the file.
 *
 * Side effects (timezone, error_reporting, flight.* settings) live in
 * bootstrap.php so Runway only rewrites the data block.
 */

const DEFAULT_JSON_FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR;

return [
    'app'       => [
        'env'      => 'development',
        'debug'    => true,
        // Trailing slash is normalized at runtime (Config::baseUrl()).
        // Use '/' for app root, or a subpath like '/myapp' / '/myapp/'.
        'base_url' => '/',
        'timezone' => 'Europe/Minsk',
    ],
    'database'  => [
        // sqlite (default — works after create-project with no MySQL)
        // or mysql. Empty string disables DB registration and post/demo routes.
        'driver'   => 'mysql',
        'host'     => 'MySql-8.4',
        'dbname'   => 'newDB',
        'user'     => 'antaNT64',
        'password' => 'root',
        // 'file_path' => __DIR__ . '/../../database.sqlite',
        'charset'  => 'utf8mb4',
    ],
    'database2' => [
        // sqlite (default — works after create-project with no MySQL)
        // or mysql. Empty string disables DB registration and post/demo routes.
        'driver'    => 'sqlite',
        'host'      => 'localhost',
        'dbname'    => '',
        'user'      => 'antaNT64',
        'password'  => '1',
        'file_path' => __DIR__ . '/../../database.sqlite',
        'charset'   => 'utf8mb4',
    ],
    'session'   => [
        'prefix'    => 'flight_sess_',
        // null = system temp /flight_sessions (see flightphp/session docs)
        // 'save_path' => null,
        'save_path' => __DIR__ . '/../../sessions',
    ],
    'runway'    => [
        'index_root' => 'public/index.php',
        'app_root'   => 'app/',
    ],
];
