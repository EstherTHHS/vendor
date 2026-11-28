<?php

declare(strict_types=1);

namespace App\Core;

interface AuthInterface
{
    public const ROLE_ADMIN = 'admin';
    public const ROLE_USER  = 'user';

    /** @return array{id:int,username:string,role:string}|null */
    public function user(): ?array;

    public function check(): bool;

    public function id(): ?int;

    public function hasRole(string $role): bool;

    public function isAdmin(): bool;

    /** Throws HttpException(401) when not logged in. */
    public function requireLogin(): void;

    /** Throws HttpException(401) for guests and HttpException(403) for wrong role. */
    public function requireRole(string $role): void;
}
