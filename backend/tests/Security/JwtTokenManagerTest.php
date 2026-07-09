<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Security\JwtTokenManager;
use App\Tests\Support\FrozenClock;
use App\Tests\Support\Fixtures;
use Lcobucci\JWT\Validation\RequiredConstraintsViolated;
use PHPUnit\Framework\TestCase;

final class JwtTokenManagerTest extends TestCase
{
    private const SECRET = 'unit-test-secret-key-of-sufficient-length-0123456789';
    private const OTHER_SECRET = 'a-completely-different-secret-key-9876543210-abcdefgh';

    public function testCreatesATokenWithThreeSegments(): void
    {
        $token = $this->manager('2026-07-09 12:00:00')->create(Fixtures::adminUser());

        self::assertCount(3, explode('.', $token), 'A JWT must have header, payload and signature.');
    }

    public function testDecodeReturnsSubjectRolesAndTimestamps(): void
    {
        $clock = FrozenClock::at('2026-07-09 12:00:00');
        $manager = new JwtTokenManager(self::SECRET, $clock, 3600);
        $user = Fixtures::adminUser('someone@leaseweb.test');

        $payload = $manager->decode($manager->create($user));

        self::assertSame('someone@leaseweb.test', $payload['sub']);
        self::assertContains('ROLE_ADMIN', $payload['roles']);
        self::assertContains('ROLE_USER', $payload['roles']);
        self::assertSame($clock->now()->getTimestamp(), $payload['iat']);
        self::assertSame($clock->now()->getTimestamp() + 3600, $payload['exp']);
    }

    public function testRejectsATokenSignedWithAnotherKey(): void
    {
        $issued = $this->manager('2026-07-09 12:00:00')->create(Fixtures::adminUser());
        $verifier = new JwtTokenManager(self::OTHER_SECRET, FrozenClock::at('2026-07-09 12:00:00'), 3600);

        $this->expectException(RequiredConstraintsViolated::class);
        $verifier->decode($issued);
    }

    public function testRejectsAnExpiredToken(): void
    {
        $issued = $this->manager('2026-07-09 12:00:00')->create(Fixtures::adminUser());
        $verifier = new JwtTokenManager(self::SECRET, FrozenClock::at('2026-07-09 13:00:01'), 3600);

        $this->expectException(RequiredConstraintsViolated::class);
        $verifier->decode($issued);
    }

    public function testRejectsMalformedTokens(): void
    {
        $this->expectException(\Throwable::class);
        $this->manager('2026-07-09 12:00:00')->decode('not-a-json-web-token');
    }

    public function testTtlIsExposed(): void
    {
        self::assertSame(1800, (new JwtTokenManager(self::SECRET, FrozenClock::at('2026-07-09 12:00:00'), 1800))->getTtl());
    }

    private function manager(string $now): JwtTokenManager
    {
        return new JwtTokenManager(self::SECRET, FrozenClock::at($now), 3600);
    }
}
