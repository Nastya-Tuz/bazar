<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Request;
use App\Http\Response;
use App\Repository\PromoRepository;

// перевірка промокоду: списку кодів API не віддає, лише відповідає про один конкретний
final class PromoController
{
    public function __construct(private readonly PromoRepository $promos)
    {
    }

    // GET /api/promo-codes/{code}
    public function show(Request $request, array $params): Response
    {
        $promo = $this->promos->find(strtoupper(trim($params['code'])));

        return $promo
            ? Response::json($promo)
            : Response::json(['error' => 'Такого промокоду не існує'], 404);
    }
}
