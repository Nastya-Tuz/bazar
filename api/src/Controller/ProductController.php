<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Request;
use App\Http\Response;
use App\Repository\ProductRepository;

// контролер каталогу: читає параметри запиту й вирішує код відповіді, SQL тут немає
final class ProductController
{
    public function __construct(private readonly ProductRepository $products)
    {
    }

    // GET /api/products?category=Авто&city=Київ
    public function index(Request $request, array $params): Response
    {
        return Response::json($this->products->all(
            $this->filter($request, 'category'),
            $this->filter($request, 'city'),
        ));
    }

    // GET /api/products/{id}
    public function show(Request $request, array $params): Response
    {
        $product = $this->products->find($params['id']);

        return $product
            ? Response::json($product)
            : Response::json(['error' => 'Товар не знайдено'], 404);
    }

    // GET /api/products/{id}/related — до 4 схожих товарів
    public function related(Request $request, array $params): Response
    {
        if (!$this->products->find($params['id'])) {
            return Response::json(['error' => 'Товар не знайдено'], 404);
        }

        return Response::json($this->products->related($params['id']));
    }

    // порожній параметр або ?category[]=… — фільтра немає
    private function filter(Request $request, string $name): ?string
    {
        $value = $request->query[$name] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }
}
