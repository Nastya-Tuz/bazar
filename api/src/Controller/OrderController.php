<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Request;
use App\Http\Response;
use App\Repository\OrderRepository;
use App\Repository\ProductRepository;
use App\Repository\PromoRepository;

// ===== ОФОРМЛЕННЯ ЗАМОВЛЕННЯ =====
// перевірка у браузері — для зручності, а справжня — тут: запит можна надіслати й без сайту.
// Ціни та знижку сервер рахує сам, з бази
final class OrderController
{
    private const MAX_QTY = 10;      // як MAX_QTY у src/stores/cart.js
    private const MAX_LINES = 50;
    private const MAX_BODY = 16_384; // байт

    public function __construct(
        private readonly ProductRepository $products,
        private readonly PromoRepository $promos,
        private readonly OrderRepository $orders,
    ) {
    }

    // POST /api/orders
    public function store(Request $request, array $params): Response
    {
        $data = strlen($request->body) <= self::MAX_BODY ? $request->json() : null;
        if ($data === null) {
            return Response::json(['error' => 'Очікується JSON-об\'єкт замовлення'], 400);
        }

        $order = [];
        foreach (['customer', 'phone', 'email', 'delivery', 'city', 'address', 'payment', 'comment'] as $field) {
            $order[$field] = is_string($data[$field] ?? null) ? trim($data[$field]) : '';
        }
        $order['phone'] = (string) preg_replace('/[\s()-]/', '', $order['phone']);

        $errors = $this->validate($order);
        [$lines, $itemsError] = $this->readItems($data['items'] ?? null);
        if ($itemsError) {
            $errors['items'] = $itemsError;
        }

        // промокод необов'язковий, але якщо його вказали — він має існувати
        $promo = null;
        $code = is_string($data['promo'] ?? null) ? strtoupper(trim($data['promo'])) : '';
        if ($code !== '' && !($promo = $this->promos->find($code))) {
            $errors['promo'] = 'Такого промокоду не існує';
        }

        if ($errors) {
            return Response::json(['errors' => $errors], 422);
        }

        $subtotal = array_sum(array_map(fn (array $line) => $line['price'] * $line['qty'], $lines));
        $discount = $this->discount($promo, $subtotal);
        // самовивіз: адреса не потрібна, зайвого не зберігаємо
        if ($order['delivery'] === 'pickup') {
            $order['city'] = $order['address'] = '';
        }
        $order['phone'] = '+380' . substr($order['phone'], -9);

        $id = $this->orders->create($order + [
            'promo_code' => $discount ? $promo['code'] : null,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $subtotal - $discount,
        ], $lines);

        return Response::json([
            'id' => $id,
            'count' => array_sum(array_column($lines, 'qty')),
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $subtotal - $discount,
        ], 201);
    }

    /** ті самі правила, що у формі (CheckoutView.vue) */
    private function validate(array $order): array
    {
        $errors = [];
        if (!preg_match('/^\S+\s+\S/u', $order['customer']) || mb_strlen($order['customer']) > 100) {
            $errors['customer'] = 'Вкажіть і ім’я, і прізвище';
        }
        if (!preg_match('/^(\+?38)?0\d{9}$/D', $order['phone'])) {
            $errors['phone'] = 'Формат: +380 XX XXX XX XX';
        }
        if (strlen($order['email']) > 254 || filter_var($order['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Перевірте email, напр. name@mail.com';
        }
        if (!in_array($order['delivery'], ['nova', 'courier', 'pickup'], true)) {
            $errors['delivery'] = 'Оберіть спосіб доставки';
        } elseif ($order['delivery'] !== 'pickup') {
            if (mb_strlen($order['city']) < 2 || mb_strlen($order['city']) > 100) {
                $errors['city'] = 'Вкажіть місто доставки';
            }
            if ($order['address'] === '' || mb_strlen($order['address']) > 200) {
                $errors['address'] = 'Вкажіть відділення або адресу доставки';
            }
        }
        if (!in_array($order['payment'], ['cash', 'card'], true)) {
            $errors['payment'] = 'Оберіть спосіб оплати';
        }
        if (mb_strlen($order['comment']) > 300) {
            $errors['comment'] = 'Коментар — не довше 300 символів';
        }

        return $errors;
    }

    /**
     * позиції кошика [{id, qty}] → рядки замовлення з цінами з бази
     * @return array{0: list<array{id: string, qty: int, price: int}>, 1: string|null}
     */
    private function readItems(mixed $items): array
    {
        if (!is_array($items) || !array_is_list($items) || !$items) {
            return [[], 'Кошик порожній'];
        }
        if (count($items) > self::MAX_LINES) {
            return [[], 'Забагато товарів в одному замовленні'];
        }

        $lines = [];
        foreach ($items as $item) {
            $id = is_array($item) ? ($item['id'] ?? null) : null;
            $qty = is_array($item) ? ($item['qty'] ?? null) : null;
            if (!is_string($id) || !is_int($qty) || $qty < 1 || $qty > self::MAX_QTY || isset($lines[$id])) {
                return [[], 'Кількість кожного товару — від 1 до ' . self::MAX_QTY];
            }
            // ціна — з бази; якщо кошик прислав свою, її ніхто не читає
            $product = $this->products->find($id);
            if (!$product) {
                return [[], 'Одного з товарів уже немає в каталозі — приберіть його з кошика'];
            }
            $lines[$id] = ['id' => $id, 'qty' => $qty, 'price' => $product['price']];
        }

        return [array_values($lines), null];
    }

    /** розмір знижки; 0 — коду немає або сума менша за поріг (як calcDiscount у src/utils/promo.js) */
    private function discount(?array $promo, int $subtotal): int
    {
        if (!$promo || $subtotal < $promo['minTotal']) {
            return 0;
        }

        return $promo['type'] === 'percent'
            ? (int) round($subtotal * $promo['value'] / 100)
            : min($promo['value'], $subtotal);
    }
}
