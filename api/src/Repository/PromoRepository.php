<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

// ===== ПРОМОКОДИ =====
final class PromoRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return array{code: string, type: string, value: int, minTotal: int, label: string}|null */
    public function find(string $code): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT code, type, value, min_total, label FROM promo_codes WHERE code = :code',
        );
        $stmt->execute(['code' => $code]);
        $row = $stmt->fetch();

        return $row ? [
            'code' => $row['code'],
            'type' => $row['type'],
            'value' => (int) $row['value'],
            'minTotal' => (int) $row['min_total'],
            'label' => $row['label'],
        ] : null;
    }
}
