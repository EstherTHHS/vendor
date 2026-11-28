<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Thin session wrapper. Uses $_SESSION in production; tests pass their own array storage.
 */
class Session
{
    /** @var array<string, mixed> */
    private array $storage;

    /** @param array<string, mixed>|null $storage */
    public function __construct(?array &$storage = null)
    {
        if ($storage === null) {
            if (session_status() !== PHP_SESSION_ACTIVE) {
                session_start([
                    'cookie_httponly' => true,
                    'cookie_samesite' => 'Lax',
                    // Behind a TLS-terminating proxy (Wasmer Edge, Cloudflare) HTTPS arrives as X-Forwarded-Proto
                    'cookie_secure'   => (($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off')
                        || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https',
                    'use_strict_mode' => true,
                ]);
            }
            $this->storage = &$_SESSION;
        } else {
            $this->storage = &$storage;
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->storage[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->storage[$key] = $value;
    }

    public function has(string $key): bool
    {
        return isset($this->storage[$key]);
    }

    public function remove(string $key): void
    {
        unset($this->storage[$key]);
    }

    /** Store a value for the next request only. */
    public function flash(string $key, mixed $value): void
    {
        $this->storage['_flash'][$key] = $value;
    }

    /** Read and clear a flashed value. */
    public function pull(string $key, mixed $default = null): mixed
    {
        $value = $this->storage['_flash'][$key] ?? $default;
        unset($this->storage['_flash'][$key]);
        return $value;
    }

    public function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public function destroy(): void
    {
        foreach (array_keys($this->storage) as $key) {
            unset($this->storage[$key]);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }
}
