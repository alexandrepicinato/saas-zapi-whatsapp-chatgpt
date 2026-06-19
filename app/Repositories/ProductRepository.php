<?php

namespace App\Repositories;

use App\Core\Database;

final class ProductRepository
{
    public function allByUser(int $userId, bool $onlyActive = false): array
    {
        $sql = 'SELECT * FROM products WHERE user_id = ?';

        if ($onlyActive) {
            $sql .= ' AND active = 1';
        }

        $sql .= ' ORDER BY sort_order ASC, id DESC';

        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute([$userId]);

        return $stmt->fetchAll();
    }

    public function listByUser(int $userId, bool $activeOnly = false): array
    {
        return $this->allByUser($userId, $activeOnly);
    }

    public function findForUser(int $id, int $userId): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM products WHERE id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([$id, $userId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function find(int $id, int $userId): ?array
    {
        return $this->findForUser($id, $userId);
    }

    public function save(int $userId, array $data, ?int $id = null, bool $canUpdatePrice = false): int
    {
        $priceLabel = '';

        if ($canUpdatePrice) {
            $priceLabel = trim($data['price_label'] ?? '');
        } elseif ($id) {
            $current = $this->findForUser($id, $userId);
            $priceLabel = trim((string) ($current['price_label'] ?? ''));
        } else {
            $priceLabel = 'Sob consulta';
        }

        $payload = [
            trim($data['name'] ?? ''),
            trim($data['category'] ?? ''),
            $priceLabel,
            trim($data['short_description'] ?? $data['description'] ?? ''),
            trim($data['details'] ?? $data['description'] ?? ''),
            trim($data['cta'] ?? ''),
            (int) ($data['sort_order'] ?? 0),
            !empty($data['active']) ? 1 : 0,
        ];

        if ($id) {
            $stmt = Database::pdo()->prepare(
                'UPDATE products
                 SET name = ?, category = ?, price_label = ?, short_description = ?, details = ?, cta = ?,
                     sort_order = ?, active = ?, updated_at = NOW()
                 WHERE id = ? AND user_id = ?'
            );
            $stmt->execute([...$payload, $id, $userId]);
            return $id;
        }

        $stmt = Database::pdo()->prepare(
            'INSERT INTO products
             (user_id, name, category, price_label, short_description, details, cta, sort_order, active, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())'
        );
        $stmt->execute([$userId, ...$payload]);

        return (int) Database::pdo()->lastInsertId();
    }

    public function create(int $userId, array $data, bool $canUpdatePrice = false): void
    {
        $this->save($userId, $data, null, $canUpdatePrice);
    }

    public function update(int $id, int $userId, array $data, bool $canUpdatePrice = false): void
    {
        $this->save($userId, $data, $id, $canUpdatePrice);
    }

    public function delete(int $id, int $userId): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM products WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);
    }
}
