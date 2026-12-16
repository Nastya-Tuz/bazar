<?php

declare(strict_types=1);

namespace App\Http;

// Запит: метод, шлях, параметри рядка й тіло — в одному об'єкті,
// щоб контролери не читали $_GET / $_SERVER напряму.
final class Request
{
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $query = [],
        public readonly string $body = '',
    ) {
    }

    public static function fromGlobals(): self
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        // /api/products/ і /api/products — той самий маршрут
        $path = $path === '/' ? '/' : rtrim($path, '/');

        return new self(
            strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            $path,
            $_GET,
            (string) file_get_contents('php://input'),
        );
    }

    // тіло запиту як JSON-об'єкт; null — якщо це не JSON-об'єкт
    public function json(): ?array
    {
        $data = json_decode($this->body, true);

        return is_array($data) && !array_is_list($data) ? $data : null;
    }
}
