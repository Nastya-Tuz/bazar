<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;
use Throwable;

// ===== ЗАМОВЛЕННЯ =====
// замовлення і його товари пишуться в одній транзакції — або все, або нічого
final class OrderRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @param array<string, int|string|null> $order
     * @param list<array{id: string, qty: int, price: int}> $lines
     * @return int номер нового замовлення
     */
    public function create(array $order, array $lines): int
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO orders (customer, phone, email, delivery, city, address, payment, comment,
                                     promo_code, subtotal, discount, total)
                 VALUES (:customer, :phone, :email, :delivery, :city, :address, :payment, :comment,
                         :promo_code, :subtotal, :discount, :total)',
            );
            $stmt->execute($order);
            $id = (int) $this->pdo->lastInsertId();

            $item = $this->pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, qty, price)
                 VALUES (:order_id, :product_id, :qty, :price)',
            );
            foreach ($lines as $line) {
                $item->execute([
                    'order_id' => $id,
                    'product_id' => $line['id'],
                    'qty' => $line['qty'],
                    'price' => $line['price'],
                ]);
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        return $id;
    }
}
