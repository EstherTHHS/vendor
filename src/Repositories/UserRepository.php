<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use InvalidArgumentException;

final class UserRepository implements UserRepositoryInterface
{
    private const ROLES = ['admin', 'user'];

    public function __construct(private readonly Database $db)
    {
    }

    public function find(int $id): ?array
    {
        return $this->db->fetchOne('SELECT id, username, role, created_at FROM users WHERE id = :id', ['id' => $id]);
    }

    public function findByUsername(string $username): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, username, password_hash, role FROM users WHERE username = :u',
            ['u' => trim($username)]
        );
    }

    public function all(): array
    {
        return $this->db->fetchAll('SELECT id, username, role, created_at FROM users ORDER BY id');
    }

    public function create(string $username, string $password, string $role = 'user'): int
    {
        $this->assertRole($role);
        $this->db->execute(
            'INSERT INTO users (username, password_hash, role) VALUES (:u, :p, :r)',
            ['u' => trim($username), 'p' => password_hash($password, PASSWORD_DEFAULT), 'r' => $role]
        );
        return $this->db->lastInsertId();
    }

    public function updateRole(int $id, string $role): bool
    {
        $this->assertRole($role);
        return $this->db->execute('UPDATE users SET role = :r WHERE id = :id', ['r' => $role, 'id' => $id]) > 0;
    }

    public function updatePassword(int $id, string $password): bool
    {
        return $this->db->execute(
            'UPDATE users SET password_hash = :p WHERE id = :id',
            ['p' => password_hash($password, PASSWORD_DEFAULT), 'id' => $id]
        ) > 0;
    }

    public function delete(int $id): bool
    {
        return $this->db->execute('DELETE FROM users WHERE id = :id', ['id' => $id]) > 0;
    }

    private function assertRole(string $role): void
    {
        if (!in_array($role, self::ROLES, true)) {
            throw new InvalidArgumentException("Invalid role [$role].");
        }
    }
}
