<?php

declare(strict_types=1);

namespace App;

use PDO;

// Підключення до бази через PDO (база — файл SQLite).
final class Database
{
    public static function connect(array $config): PDO
    {
        // для SQLite тека з файлом бази має існувати
        if (str_starts_with($config['dsn'], 'sqlite:')) {
            $dir = dirname(substr($config['dsn'], strlen('sqlite:')));
            // @ — щоб попередження PHP не потрапило у відповідь; помилку кидаємо самі
            if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
                throw new \RuntimeException("Не вдалося створити теку бази: $dir");
            }
        }

        $pdo = new PDO($config['dsn'], $config['user'], $config['pass'], [
            // помилка SQL = виняток, а не тиша
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            // рядок = асоціативний масив
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // справжні підготовлені запити
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            // SQLite за замовчуванням не перевіряє зовнішні ключі
            $pdo->exec('PRAGMA foreign_keys = ON');
            // якщо база зайнята іншим запитом — почекати до 3 с, а не падати одразу
            $pdo->exec('PRAGMA busy_timeout = 3000');
        }

        return $pdo;
    }
}
