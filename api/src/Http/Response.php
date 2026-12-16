<?php

declare(strict_types=1);

namespace App\Http;

// Відповідь — єдине місце в проєкті, де є echo і header().
final class Response
{
    public function __construct(
        public readonly int $status,
        public readonly mixed $data = null,
        public readonly array $headers = [],
    ) {
    }

    public static function json(mixed $data, int $status = 200, array $headers = []): self
    {
        return new self($status, $data, $headers);
    }

    public static function noContent(array $headers = []): self
    {
        return new self(204, null, $headers);
    }

    public function send(string $corsOrigin): void
    {
        http_response_code($this->status);

        // CORS: Vue (localhost:5173) і API (localhost:8000) на різних портах
        header('Access-Control-Allow-Origin: ' . $corsOrigin);
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');
        header('Vary: Origin');
        // браузер не вгадує тип вмісту — лише JSON
        header('X-Content-Type-Options: nosniff');

        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }

        if ($this->status === 204) {
            return;
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(
            $this->data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        );
    }
}
