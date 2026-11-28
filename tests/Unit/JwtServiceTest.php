<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\JwtService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class JwtServiceTest extends TestCase
{
    private const SECRET = 'test-secret-that-is-at-least-32-characters-long';
    private const USER = ['id' => 5, 'username' => 'alice', 'role' => 'admin'];

    public function testIssueAndVerifyRoundTrip(): void
    {
        $jwt = new JwtService(self::SECRET, 3600, 'test');
        self::assertSame(self::USER, $jwt->verify($jwt->issue(self::USER)));
    }

    public function testExpiredTokenIsRejected(): void
    {
        $jwt = new JwtService(self::SECRET, 60, 'test');
        self::assertNull($jwt->verify($jwt->issue(self::USER, time() - 3600)));
    }

    public function testTamperedTokenIsRejected(): void
    {
        $jwt = new JwtService(self::SECRET, 3600, 'test');
        [$h, $p, $s] = explode('.', $jwt->issue(['role' => 'user'] + self::USER));
        $payload = json_decode(base64_decode(strtr($p, '-_', '+/')), true);
        $payload['role'] = 'admin';
        $forged = rtrim(strtr(base64_encode((string) json_encode($payload)), '+/', '-_'), '=');
        self::assertNull($jwt->verify("$h.$forged.$s"));
    }

    public function testTokenFromOtherSecretOrIssuerIsRejected(): void
    {
        $token = (new JwtService(self::SECRET . 'x', 3600, 'test'))->issue(self::USER);
        self::assertNull((new JwtService(self::SECRET, 3600, 'test'))->verify($token));

        $token = (new JwtService(self::SECRET, 3600, 'other'))->issue(self::USER);
        self::assertNull((new JwtService(self::SECRET, 3600, 'test'))->verify($token));
    }

    public function testGarbageIsRejected(): void
    {
        self::assertNull((new JwtService(self::SECRET))->verify('not.a.token'));
    }

    public function testShortSecretIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new JwtService('short');
    }
}
