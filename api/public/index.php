<?php

declare(strict_types=1);

// ===== ТОЧКА ВХОДУ =====
// збирає об'єкти, реєструє маршрути й ловить винятки;
// бізнес-логіка — у контролерах, SQL — у репозиторіях

use App\Controller\OrderController;
use App\Controller\ProductController;
use App\Controller\PromoController;
use App\Database;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use App\Repository\PromoRepository;

require __DIR__ . '/../vendor/autoload.php';

$config = require __DIR__ . '/../config.php';
$request = Request::fromGlobals();

try {
    $pdo = Database::connect($config);
    $productRepo = new ProductRepository($pdo);
    $promoRepo = new PromoRepository($pdo);

    $products = new ProductController($productRepo);
    $promos = new PromoController($promoRepo);
    $orders = new OrderController($productRepo, $promoRepo, new OrderRepository($pdo));

    $router = new Router();
    $router->get('/api/products', [$products, 'index']);
    $router->get('/api/products/{id}', [$products, 'show']);
    $router->get('/api/products/{id}/related', [$products, 'related']);
    $router->get('/api/promo-codes/{code}', [$promos, 'show']);
    $router->post('/api/orders', [$orders, 'store']);

    $response = $router->dispatch($request);
} catch (Throwable $e) {
    // деталі — в лог сервера, клієнту — без стеку, SQL і шляхів
    error_log((string) $e);
    $response = Response::json(['error' => 'Внутрішня помилка сервера'], 500);
}

$response->send($config['cors_origin']);
