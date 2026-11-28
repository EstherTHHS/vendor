<?php

declare(strict_types=1);

namespace App\Core;

use App\Repositories\UserRepositoryInterface;

/**
 * Session-based authentication for the web UI.
 * The logged-in user (id, username, role) is stored in $_SESSION['user'].
 */
final class SessionAuth implements AuthInterface
{
    public function __construct(
        private readonly Session $session,
        private readonly UserRepositoryInterface $users,
    ) {
    }

    public function attempt(string $username, string $password): bool
    {
        $user = $this->users->findByUsername($username);
        if ($user === null || !password_verify($password, $user['password_hash'])) {
            return false;
        }
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $this->users->updatePassword((int) $user['id'], $password);
        }
        $this->login($user);
        return true;
    }

    /** @param array<string, mixed> $user */
    public function login(array $user): void
    {
        $this->session->regenerate(); // prevent session fixation
        $this->session->set('user', [
            'id'       => (int) $user['id'],
            'username' => (string) $user['username'],
            'role'     => (string) $user['role'],
        ]);
    }

    public function logout(): void
    {
        $this->session->destroy();
    }

    public function user(): ?array
    {
        $user = $this->session->get('user');
        return is_array($user) ? $user : null;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function id(): ?int
    {
        return $this->user()['id'] ?? null;
    }

    public function hasRole(string $role): bool
    {
        return ($this->user()['role'] ?? null) === $role;
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN);
    }

    public function requireLogin(): void
    {
        if (!$this->check()) {
            throw new HttpException(401, 'Please log in to continue.');
        }
    }

    public function requireRole(string $role): void
    {
        $this->requireLogin();
        if (!$this->hasRole($role)) {
            throw new HttpException(403, 'You are not allowed to access this page.');
        }
    }
}
