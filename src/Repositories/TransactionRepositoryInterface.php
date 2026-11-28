<?php

declare(strict_types=1);

namespace App\Repositories;

interface TransactionRepositoryInterface
{
    /** @param array{user_id:int,product_id:int,product_name:string,quantity:int,unit_price:float,total_price:float} $data */
    public function create(array $data): int;

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array;

    /** @return array{items:list<array<string,mixed>>,total:int,page:int,per_page:int,last_page:int} */
    public function paginate(int $page = 1, int $perPage = 20, ?int $userId = null): array;

    public function delete(int $id): bool;
}
