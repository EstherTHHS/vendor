<?php

declare(strict_types=1);

namespace App\Core;

/**
 * AuthInterface implementation backed by verified JWT claims (used by the REST API).
 */
final class TokenAuth implements AuthInterface
{
    /** @param array{id:int,username:string,role:string}|null $user */
    public function __construct(private ?array $user = null)
    {
    }

    public function setUser(?array $user): void
    {
        $this->user = $user;
    }

    public function user(): ?array
    {
        return $this->user;
    }

    public function check(): bool
    {
        return $this->user !== null;
    }

    public function id(): ?int
    {
        return $this->user['id'] ?? null;
    }

    public function hasRole(string $role): bool
    {
        return ($this->user['role'] ?? null) === $role;
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN);
    }

    public function requireLogin(): void
    {
        if (!$this->check()) {
            throw new HttpException(401, 'Missing or invalid token.');
        }
    }

    public function requireRole(string $role): void
    {
        $this->requireLogin();
        if (!$this->hasRole($role)) {
            throw new HttpException(403, 'Insufficient permissions.');
        }
    }
}
