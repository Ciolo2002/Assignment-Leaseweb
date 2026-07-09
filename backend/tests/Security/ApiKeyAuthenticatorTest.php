<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Repository\ApiKeyRepository;
use App\Security\ApiConsumer;
use App\Security\ApiKeyAuthenticator;
use App\Security\ApiKeyGenerator;
use App\Tests\Support\Fixtures;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;

final class ApiKeyAuthenticatorTest extends TestCase
{
    public function testSupportsApiKeyBearerTokens(): void
    {
        self::assertTrue($this->authenticator($this->repository())->supports($this->request('/api/servers', 'Bearer lsw_abc123')));
    }

    public function testDoesNotSupportPlainJwtBearerTokens(): void
    {
        self::assertFalse($this->authenticator($this->repository())->supports($this->request('/api/servers', 'Bearer eyJhbGciOi.payload.sig')));
    }

    public function testDoesNotSupportLoginRoute(): void
    {
        self::assertFalse($this->authenticator($this->repository())->supports($this->request('/api/auth/login', 'Bearer lsw_abc123')));
    }

    public function testAuthenticatesAKnownKeyIntoAnApiConsumer(): void
    {
        $generator = new ApiKeyGenerator();
        $token = 'lsw_'.str_repeat('b', 64);
        $repository = $this->repository();
        $repository->expects(self::once())
            ->method('findOneByTokenHash')
            ->with($generator->hash($token))
            ->willReturn(Fixtures::apiKey(42, 'CI pipeline', 'lsw_abcd1234', new \DateTimeImmutable('2026-07-09 12:00:00')));

        $passport = (new ApiKeyAuthenticator($repository, $generator))
            ->authenticate($this->request('/api/servers', 'Bearer '.$token));

        $badge = $passport->getBadge(UserBadge::class);
        self::assertSame('api-key-42', $badge->getUserIdentifier());

        $consumer = ($badge->getUserLoader())($badge->getUserIdentifier());
        self::assertInstanceOf(ApiConsumer::class, $consumer);
        self::assertSame(['ROLE_API'], $consumer->getRoles());
    }

    public function testRejectsAnUnknownKey(): void
    {
        $repository = $this->repository();
        $repository->method('findOneByTokenHash')->willReturn(null);

        $this->expectException(CustomUserMessageAuthenticationException::class);
        $this->authenticator($repository)->authenticate($this->request('/api/servers', 'Bearer lsw_unknown'));
    }

    public function testFailureReturnsUnauthorizedJson(): void
    {
        $response = $this->authenticator($this->repository())->onAuthenticationFailure(
            $this->request('/api/servers', 'Bearer lsw_unknown'),
            new CustomUserMessageAuthenticationException('Invalid API key.'),
        );

        self::assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
        self::assertSame('unauthorized', json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR)['error']);
    }

    private function authenticator(ApiKeyRepository $repository): ApiKeyAuthenticator
    {
        return new ApiKeyAuthenticator($repository, new ApiKeyGenerator());
    }

    private function repository(): ApiKeyRepository
    {
        return $this->createMock(ApiKeyRepository::class);
    }

    private function request(string $path, ?string $authorization = null): Request
    {
        $request = Request::create($path);

        if (null !== $authorization) {
            $request->headers->set('Authorization', $authorization);
        }

        return $request;
    }
}
