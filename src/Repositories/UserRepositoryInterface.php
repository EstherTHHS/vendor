<?php

declare(strict_types=1);

namespace App\Repositories;

interface UserRepositoryInterface
{
    /** @return array<string, mixed>|null */
    public function find(int $id): ?array;

    /** @return array<string, mixed>|null includes password_hash */
    public function findByUsername(string $username): ?array;

    /** @return list<array<string, mixed>> */
    public function all(): array;

    public function create(string $username, string $password, string $role = 'user'): int;

    public function updateRole(int $id, string $role): bool;

    public function updatePassword(int $id, string $password): bool;

    public function delete(int $id): bool;
}
