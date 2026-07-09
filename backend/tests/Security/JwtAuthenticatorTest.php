<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Security\JwtAuthenticator;
use App\Security\JwtTokenManager;
use App\Tests\Support\FrozenClock;
use App\Tests\Support\Fixtures;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;

final class JwtAuthenticatorTest extends TestCase
{
    private const SECRET = 'unit-test-secret-key-of-sufficient-length-0123456789';

    public function testSupportsABearerJwt(): void
    {
        self::assertTrue($this->authenticator()->supports($this->request('/api/servers', 'Bearer eyJhbGciOi.payload.sig')));
    }

    public function testDoesNotSupportApiKeyBearerTokens(): void
    {
        self::assertFalse($this->authenticator()->supports($this->request('/api/servers', 'Bearer lsw_abc123')));
    }

    public function testDoesNotSupportLoginRoute(): void
    {
        self::assertFalse($this->authenticator()->supports($this->request('/api/auth/login', 'Bearer eyJhbGciOi.payload.sig')));
    }

    public function testDoesNotSupportRequestsWithoutAuthorizationHeader(): void
    {
        self::assertFalse($this->authenticator()->supports($this->request('/api/servers')));
    }

    public function testAuthenticatesAValidTokenIntoAUserBadge(): void
    {
        $manager = new JwtTokenManager(self::SECRET, FrozenClock::at('2026-07-09 12:00:00'), 3600);
        $token = $manager->create(Fixtures::adminUser('admin@leaseweb.test'));

        $passport = (new JwtAuthenticator($manager))->authenticate($this->request('/api/servers', 'Bearer '.$token));

        self::assertSame('admin@leaseweb.test', $passport->getBadge(UserBadge::class)->getUserIdentifier());
    }

    public function testRejectsAnEmptyToken(): void
    {
        $this->expectException(CustomUserMessageAuthenticationException::class);
        $this->authenticator()->authenticate($this->request('/api/servers', 'Bearer '));
    }

    public function testRejectsAnInvalidToken(): void
    {
        $this->expectException(CustomUserMessageAuthenticationException::class);
        $this->authenticator()->authenticate($this->request('/api/servers', 'Bearer garbage-token'));
    }

    public function testEntryPointReturnsUnauthorizedJson(): void
    {
        $response = $this->authenticator()->start($this->request('/api/servers'));

        self::assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
        self::assertSame('unauthorized', $this->json($response)['error']);
        self::assertSame('Authentication required.', $this->json($response)['message']);
    }

    public function testFailureReturnsUnauthorizedJson(): void
    {
        $response = $this->authenticator()->onAuthenticationFailure(
            $this->request('/api/servers'),
            new CustomUserMessageAuthenticationException('Invalid or expired authentication token.'),
        );

        self::assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
        self::assertSame('unauthorized', $this->json($response)['error']);
    }

    private function authenticator(): JwtAuthenticator
    {
        return new JwtAuthenticator(new JwtTokenManager(self::SECRET, FrozenClock::at('2026-07-09 12:00:00'), 3600));
    }

    private function request(string $path, ?string $authorization = null): Request
    {
        $request = Request::create($path);

        if (null !== $authorization) {
            $request->headers->set('Authorization', $authorization);
        }

        return $request;
    }

    /**
     * @return array<string, mixed>
     */
    private function json(Response $response): array
    {
        return json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
    }
}
