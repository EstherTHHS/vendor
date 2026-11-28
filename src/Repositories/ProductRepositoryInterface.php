<?php

declare(strict_types=1);

namespace App\Repositories;

interface ProductRepositoryInterface
{
    public const SORTABLE = ['id', 'name', 'price', 'quantity_available'];

    /**
     * @return array{items:list<array<string,mixed>>,total:int,page:int,per_page:int,last_page:int,sort:string,dir:string}
     */
    public function paginate(int $page = 1, int $perPage = 10, string $sort = 'id', string $dir = 'asc'): array;

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array;

    /** Same as find() but locks the row (SELECT ... FOR UPDATE) – call inside a transaction. */
    public function findForUpdate(int $id): ?array;

    public function nameExists(string $name, ?int $exceptId = null): bool;

    /** @param array{name:string,price:string|float,quantity_available:int} $data */
    public function create(array $data): int;

    /** @param array{name:string,price:string|float,quantity_available:int} $data */
    public function update(int $id, array $data): bool;

    public function delete(int $id): bool;

    /** Atomically decrement stock; returns false if not enough stock. */
    public function decrementStock(int $id, int $quantity): bool;
}
