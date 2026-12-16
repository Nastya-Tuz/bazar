<?php

declare(strict_types=1);

// composer db: створює таблиці й наповнює каталог.
// Безпечно запускати повторно: схема — IF NOT EXISTS, дані — upsert, замовлення не чіпаються

use App\Database;

require __DIR__ . '/../vendor/autoload.php';

$config = require __DIR__ . '/../config.php';
$pdo = Database::connect($config);

$pdo->beginTransaction();
try {
    $pdo->exec((string) file_get_contents(__DIR__ . '/../db/schema.sql'));
    $pdo->exec((string) file_get_contents(__DIR__ . '/../db/seed.sql'));
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'Помилка: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

$products = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$orders = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
echo "База готова: {$config['dsn']}, товарів: {$products}, замовлень: {$orders}" . PHP_EOL;
