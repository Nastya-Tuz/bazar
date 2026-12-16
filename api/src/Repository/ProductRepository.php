<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;

// ===== ТОВАРИ =====
// увесь SQL каталогу — тут; дані підставляються лише через prepare() + execute().
// Формат відповіді той самий, що був у products.json, тому компоненти Vue не змінювались
final class ProductRepository
{
    private const COLUMNS = 'p.id, p.title, p.price, p.category, p.city, p.condition,
        p.description, p.image, p.image_small, p.alt, p.created_at';

    public function __construct(private readonly PDO $pdo)
    {
    }

    /** усі товари, найновіші першими; за бажанням — лише однієї категорії та/або міста */
    public function all(?string $category = null, ?string $city = null): array
    {
        // у SQL додаються лише готові умови з цього коду, а самі значення йдуть окремо в $values
        $where = [];
        $values = [];
        if ($category !== null) {
            $where[] = 'p.category = :category';
            $values['category'] = $category;
        }
        if ($city !== null) {
            $where[] = 'p.city = :city';
            $values['city'] = $city;
        }

        $stmt = $this->pdo->prepare(
            'SELECT ' . self::COLUMNS . ' FROM products p'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY p.created_at DESC, p.id',
        );
        $stmt->execute($values);

        return array_map($this->toApi(...), $stmt->fetchAll());
    }

    public function find(string $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT ' . self::COLUMNS . ' FROM products p WHERE p.id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ? $this->toApi($row) : null;
    }

    /** схожі: та сама категорія, найближчі за ціною, без самого товару */
    public function related(string $id, int $limit = 4): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT ' . self::COLUMNS . '
             FROM products p
             JOIN products base ON base.id = :id
             WHERE p.category = base.category AND p.id <> base.id
             ORDER BY ABS(p.price - base.price), p.id
             LIMIT :limit',
        );
        $stmt->bindValue('id', $id);
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return array_map($this->toApi(...), $stmt->fetchAll());
    }

    // рядок таблиці → JSON-формат каталогу
    private function toApi(array $row): array
    {
        return [
            'id' => $row['id'],
            'title' => $row['title'],
            'price' => (int) $row['price'],
            'category' => $row['category'],
            'city' => $row['city'],
            'condition' => $row['condition'],
            'description' => $row['description'],
            'image' => $row['image'],
            'imageSmall' => $row['image_small'],
            'alt' => $row['alt'],
            'createdAt' => $row['created_at'],
        ];
    }
}
