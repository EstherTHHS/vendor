<?php

declare(strict_types=1);

namespace App\Core;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use InvalidArgumentException;
use Throwable;

/**
 * Issues and verifies HS256 JSON Web Tokens for the REST API.
 */
final class JwtService
{
    private const ALGO = 'HS256';

    public function __construct(
        private readonly string $secret,
        private readonly int $ttl = 3600,
        private readonly string $issuer = 'vending-machine',
    ) {
        if (strlen($secret) < 32) {
            throw new InvalidArgumentException('JWT_SECRET must be at least 32 characters long.');
        }
    }

    /** @param array{id:int,username:string,role:string} $user */
    public function issue(array $user, ?int $now = null): string
    {
        $now ??= time();
        return JWT::encode([
            'iss'      => $this->issuer,
            'sub'      => (string) $user['id'],
            'username' => $user['username'],
            'role'     => $user['role'],
            'iat'      => $now,
            'nbf'      => $now,
            'exp'      => $now + $this->ttl,
        ], $this->secret, self::ALGO);
    }

    public function ttl(): int
    {
        return $this->ttl;
    }

    /**
     * @return array{id:int,username:string,role:string}|null null when token is invalid/expired
     */
    public function verify(string $token): ?array
    {
        try {
            $claims = (array) JWT::decode($token, new Key($this->secret, self::ALGO));
        } catch (Throwable) {
            return null;
        }
        if (($claims['iss'] ?? null) !== $this->issuer || !isset($claims['sub'], $claims['role'])) {
            return null;
        }
        return [
            'id'       => (int) $claims['sub'],
            'username' => (string) ($claims['username'] ?? ''),
            'role'     => (string) $claims['role'],
        ];
    }
}
