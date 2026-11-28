<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class TransactionRepository implements TransactionRepositoryInterface
{
    public function __construct(private readonly Database $db)
    {
    }

    public function create(array $data): int
    {
        $this->db->execute(
            'INSERT INTO transactions (user_id, product_id, product_name, quantity, unit_price, total_price)
             VALUES (:user_id, :product_id, :product_name, :quantity, :unit_price, :total_price)',
            [
                'user_id'      => $data['user_id'],
                'product_id'   => $data['product_id'],
                'product_name' => $data['product_name'],
                'quantity'     => $data['quantity'],
                'unit_price'   => number_format((float) $data['unit_price'], 3, '.', ''),
                'total_price'  => number_format((float) $data['total_price'], 3, '.', ''),
            ]
        );
        return $this->db->lastInsertId();
    }

    public function find(int $id): ?array
    {
        $row = $this->db->fetchOne(
            'SELECT t.*, u.username FROM transactions t JOIN users u ON u.id = t.user_id WHERE t.id = :id',
            ['id' => $id]
        );
        return $row ? $this->cast($row) : null;
    }

    public function paginate(int $page = 1, int $perPage = 20, ?int $userId = null): array
    {
        $perPage = max(1, min(100, $perPage));
        $where   = $userId !== null ? 'WHERE t.user_id = :uid' : '';
        $params  = $userId !== null ? ['uid' => $userId] : [];

        $total = (int) $this->db->fetchOne("SELECT COUNT(*) AS c FROM transactions t $where", $params)['c'];
        $last  = max(1, (int) ceil($total / $perPage));
        $page  = max(1, min($page, $last));

        $items = $this->db->fetchAll(
            "SELECT t.*, u.username FROM transactions t JOIN users u ON u.id = t.user_id $where
             ORDER BY t.created_at DESC, t.id DESC LIMIT :limit OFFSET :offset",
            $params + ['limit' => $perPage, 'offset' => ($page - 1) * $perPage]
        );

        return [
            'items'     => array_map([$this, 'cast'], $items),
            'total'     => $total,
            'page'      => $page,
            'per_page'  => $perPage,
            'last_page' => $last,
        ];
    }

    public function delete(int $id): bool
    {
        return $this->db->execute('DELETE FROM transactions WHERE id = :id', ['id' => $id]) > 0;
    }

    private function cast(array $row): array
    {
        foreach (['id', 'user_id', 'quantity'] as $k) {
            $row[$k] = (int) $row[$k];
        }
        $row['product_id']  = $row['product_id'] === null ? null : (int) $row['product_id'];
        $row['unit_price']  = (float) $row['unit_price'];
        $row['total_price'] = (float) $row['total_price'];
        return $row;
    }
}
