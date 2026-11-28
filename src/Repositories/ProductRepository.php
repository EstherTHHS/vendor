<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class ProductRepository implements ProductRepositoryInterface
{
    private const COLUMNS = 'id, name, price, quantity_available, created_at, updated_at';

    public function __construct(private readonly Database $db)
    {
    }

    public function paginate(int $page = 1, int $perPage = 10, string $sort = 'id', string $dir = 'asc'): array
    {
        // Whitelist sort column/direction – they can't be bound as parameters.
        $sort    = in_array($sort, self::SORTABLE, true) ? $sort : 'id';
        $dir     = strtolower($dir) === 'desc' ? 'desc' : 'asc';
        $perPage = max(1, min(100, $perPage));
        $total   = (int) $this->db->fetchOne('SELECT COUNT(*) AS c FROM products')['c'];
        $last    = max(1, (int) ceil($total / $perPage));
        $page    = max(1, min($page, $last));

        $items = $this->db->fetchAll(
            sprintf('SELECT %s FROM products ORDER BY %s %s, id ASC LIMIT :limit OFFSET :offset', self::COLUMNS, $sort, $dir),
            ['limit' => $perPage, 'offset' => ($page - 1) * $perPage]
        );

        return [
            'items'     => array_map([$this, 'cast'], $items),
            'total'     => $total,
            'page'      => $page,
            'per_page'  => $perPage,
            'last_page' => $last,
            'sort'      => $sort,
            'dir'       => $dir,
        ];
    }

    public function find(int $id): ?array
    {
        $row = $this->db->fetchOne('SELECT ' . self::COLUMNS . ' FROM products WHERE id = :id', ['id' => $id]);
        return $row ? $this->cast($row) : null;
    }

    public function findForUpdate(int $id): ?array
    {
        $row = $this->db->fetchOne('SELECT ' . self::COLUMNS . ' FROM products WHERE id = :id FOR UPDATE', ['id' => $id]);
        return $row ? $this->cast($row) : null;
    }

    public function nameExists(string $name, ?int $exceptId = null): bool
    {
        return $this->db->fetchOne(
            'SELECT 1 FROM products WHERE name = :name AND id <> :id',
            ['name' => trim($name), 'id' => $exceptId ?? 0]
        ) !== null;
    }

    public function create(array $data): int
    {
        $this->db->execute(
            'INSERT INTO products (name, price, quantity_available) VALUES (:name, :price, :qty)',
            ['name' => trim($data['name']), 'price' => (string) $data['price'], 'qty' => (int) $data['quantity_available']]
        );
        return $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $this->db->execute(
            'UPDATE products SET name = :name, price = :price, quantity_available = :qty WHERE id = :id',
            ['name' => trim($data['name']), 'price' => (string) $data['price'], 'qty' => (int) $data['quantity_available'], 'id' => $id]
        );
        return $this->find($id) !== null;
    }

    public function delete(int $id): bool
    {
        return $this->db->execute('DELETE FROM products WHERE id = :id', ['id' => $id]) > 0;
    }

    public function decrementStock(int $id, int $quantity): bool
    {
        // The WHERE guard makes this safe even without the row lock.
        return $this->db->execute(
            'UPDATE products SET quantity_available = quantity_available - :q WHERE id = :id AND quantity_available >= :q2',
            ['q' => $quantity, 'id' => $id, 'q2' => $quantity]
        ) === 1;
    }

    /** @param array<string, mixed> $row */
    private function cast(array $row): array
    {
        $row['id']                 = (int) $row['id'];
        $row['price']              = (float) $row['price'];
        $row['quantity_available'] = (int) $row['quantity_available'];
        return $row;
    }
}
