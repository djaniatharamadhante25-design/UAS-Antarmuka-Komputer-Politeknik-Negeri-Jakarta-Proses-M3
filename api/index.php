<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// 1. Prepare writable directories in /tmp for serverless environment
$storagePath = '/tmp/storage';
$dirs = [
    '/tmp/views',
    $storagePath,
    $storagePath . '/framework',
    $storagePath . '/framework/views',
    $storagePath . '/framework/cache',
    $storagePath . '/framework/cache/data',
    $storagePath . '/framework/sessions',
    $storagePath . '/logs',
];

foreach ($dirs as $dir) {
    if (! is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
}

// 2. Set environment defaults for serverless environment
putenv('VIEW_COMPILED_PATH=/tmp/views');
$_ENV['VIEW_COMPILED_PATH'] = '/tmp/views';

// Force HTTPS on Vercel
$_SERVER['HTTPS'] = 'on';
$_SERVER['SERVER_PORT'] = 443;
$host = $_SERVER['HTTP_HOST'] ?? 'otaku-track-azure.vercel.app';
putenv("APP_URL=https://{$host}");
$_ENV['APP_URL'] = "https://{$host}";
putenv("ASSET_URL=https://{$host}");
$_ENV['ASSET_URL'] = "https://{$host}";

if (empty($_ENV['APP_KEY']) && ! getenv('APP_KEY')) {
    putenv('APP_KEY=base64:5nHw0MHWC1QoRUHUCkGfU8Rkhyc39ODjaThZDTqlr8k=');
    $_ENV['APP_KEY'] = 'base64:5nHw0MHWC1QoRUHUCkGfU8Rkhyc39ODjaThZDTqlr8k=';
}

if (empty($_ENV['SESSION_DRIVER']) && ! getenv('SESSION_DRIVER')) {
    putenv('SESSION_DRIVER=cookie');
    $_ENV['SESSION_DRIVER'] = 'cookie';
}

if (empty($_ENV['CACHE_STORE']) && ! getenv('CACHE_STORE')) {
    putenv('CACHE_STORE=array');
    $_ENV['CACHE_STORE'] = 'array';
}

if (empty($_ENV['OTAKU_CACHE_STORE']) && ! getenv('OTAKU_CACHE_STORE')) {
    putenv('OTAKU_CACHE_STORE=array');
    $_ENV['OTAKU_CACHE_STORE'] = 'array';
}

if (empty($_ENV['LOG_CHANNEL']) && ! getenv('LOG_CHANNEL')) {
    putenv('LOG_CHANNEL=stderr');
    $_ENV['LOG_CHANNEL'] = 'stderr';
}

// 3. Database configuration: support external Cloud DB (MySQL/Postgres) or /tmp SQLite fallback
if (empty($_ENV['DB_URL']) && ! getenv('DB_URL') && (! empty($_ENV['DATABASE_URL']) || getenv('DATABASE_URL'))) {
    $dbUrl = $_ENV['DATABASE_URL'] ?? getenv('DATABASE_URL');
    putenv("DB_URL={$dbUrl}");
    $_ENV['DB_URL'] = $dbUrl;
}

$hasExternalDb = ! empty($_ENV['DB_HOST']) || getenv('DB_HOST') || ! empty($_ENV['DB_URL']) || getenv('DB_URL');
if ($hasExternalDb) {
    if (empty($_ENV['DB_CONNECTION']) && ! getenv('DB_CONNECTION')) {
        $dbUrl = (string) ($_ENV['DB_URL'] ?? getenv('DB_URL') ?? '');
        $dbPort = (string) ($_ENV['DB_PORT'] ?? getenv('DB_PORT') ?? '');
        $driver = (str_starts_with($dbUrl, 'postgres') || $dbPort === '5432') ? 'pgsql' : 'mysql';
        putenv("DB_CONNECTION={$driver}");
        $_ENV['DB_CONNECTION'] = $driver;
    }
} else {
    $sqlitePath = '/tmp/database.sqlite';
    $seedPath = __DIR__ . '/../database/vercel_seed.sqlite';

    if ((! file_exists($sqlitePath) || filesize($sqlitePath) < 1024) && file_exists($seedPath)) {
        @copy($seedPath, $sqlitePath);
        @chmod($sqlitePath, 0666);
    } elseif (! file_exists($sqlitePath)) {
        @touch($sqlitePath);
        @chmod($sqlitePath, 0666);
    }

    putenv('DB_CONNECTION=sqlite');
    $_ENV['DB_CONNECTION'] = 'sqlite';
    putenv("DB_DATABASE={$sqlitePath}");
    $_ENV['DB_DATABASE'] = $sqlitePath;
}

// 4. Register Composer autoloader
require __DIR__ . '/../vendor/autoload.php';

// 5. Bootstrap Laravel
/** @var Application $app */
$app = require_once __DIR__ . '/../bootstrap/app.php';

// 6. Force storage path to /tmp/storage so Laravel never touches read-only /var/task
$app->useStoragePath($storagePath);

// 7. Handle request
$app->handleRequest(Request::capture());
