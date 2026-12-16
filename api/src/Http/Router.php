<?php

declare(strict_types=1);

namespace App\Http;

// Роутер: шлях + метод → обробник.
// Шаблон '/api/products/{id}' перетворюється на регулярний вираз, {id} потрапляє в $params.
final class Router
{
    /** @var list<array{method: string, regex: string, handler: callable}> */
    private array $routes = [];

    public function get(string $pattern, callable $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, callable $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    private function add(string $method, string $pattern, callable $handler): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $pattern) . '$#u';
        $this->routes[] = ['method' => $method, 'regex' => $regex, 'handler' => $handler];
    }

    public function dispatch(Request $request): Response
    {
        // preflight: перед POST із JSON браузер питає дозволу запитом OPTIONS
        if ($request->method === 'OPTIONS') {
            return Response::noContent();
        }

        $allowed = [];
        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $request->path, $match)) {
                continue;
            }
            if ($route['method'] !== $request->method) {
                $allowed[] = $route['method'];
                continue;
            }
            $params = array_filter($match, 'is_string', ARRAY_FILTER_USE_KEY);

            return ($route['handler'])($request, array_map('rawurldecode', $params));
        }

        // шлях відомий, але метод інший → 405, інакше → 404
        if ($allowed) {
            return Response::json(
                ['error' => 'Метод не підтримується'],
                405,
                ['Allow' => implode(', ', array_unique($allowed))],
            );
        }

        return Response::json(['error' => 'Не знайдено'], 404);
    }
}
