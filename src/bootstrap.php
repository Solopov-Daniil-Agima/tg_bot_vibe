<?php

declare(strict_types=1);

use Dotenv\Dotenv;
use Illuminate\Database\Capsule\Manager as Capsule;

require_once __DIR__ . '/../vendor/autoload.php';

if (is_file(__DIR__ . '/../.env')) {
    Dotenv::createImmutable(__DIR__ . '/..')->safeLoad();
}

$capsule = new Capsule();

$driver = $_ENV['DB_DRIVER'] ?? 'sqlite';

if ($driver === 'sqlite') {
    $capsule->addConnection([
        'driver' => 'sqlite',
        'database' => __DIR__ . '/../' . ($_ENV['DB_DATABASE'] ?? 'storage/database.sqlite'),
        'prefix' => '',
    ]);
} else {
    $capsule->addConnection([
        'driver' => $driver,
        'host' => $_ENV['DB_HOST'] ?? '127.0.0.1',
        'port' => (int)($_ENV['DB_PORT'] ?? 3306),
        'database' => $_ENV['DB_DATABASE'] ?? 'telegram_bot',
        'username' => $_ENV['DB_USERNAME'] ?? 'root',
        'password' => $_ENV['DB_PASSWORD'] ?? '',
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
        'prefix' => '',
    ]);
}

$capsule->setAsGlobal();
$capsule->bootEloquent();
