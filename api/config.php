<?php

declare(strict_types=1);

// налаштування — зі змінних оточення, у коді немає ні паролів, ні шляхів сервера
return [
    // за замовчуванням — файл SQLite у var/ (нічого не треба встановлювати)
    'dsn' => getenv('DB_DSN') ?: 'sqlite:' . __DIR__ . '/var/bazar.sqlite',
    'user' => getenv('DB_USER') ?: null,
    'pass' => getenv('DB_PASS') ?: null,
    // звідки браузеру дозволено звертатися до API (Vite dev-сервер)
    'cors_origin' => getenv('CORS_ORIGIN') ?: 'http://localhost:5173',
];
