<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Controller\AuthController;
use App\Repository\UserRepository;
use App\Security\JwtTokenManager;
use App\Tests\Support\FrozenClock;
use App\Tests\Support\Fixtures;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\LimiterInterface;
use Symfony\Component\RateLimiter\RateLimit;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

final class AuthControllerTest extends TestCase
{
    private const SECRET = 'unit-test-secret-key-of-sufficient-length-0123456789';

    public function testLoginReturnsATokenAndUserOnValidCredentials(): void
    {
        $user = Fixtures::adminUser('admin@leaseweb.test');

        $users = $this->createMock(UserRepository::class);
        $users->method('findOneByEmail')->with('admin@leaseweb.test')->willReturn($user);

        $hasher = $this->createMock(UserPasswordHasherInterface::class);
        $hasher->method('isPasswordValid')->with($user, 'secret')->willReturn(true);

        $limiter = $this->createMock(LimiterInterface::class);
        $limiter->method('consume')->willReturn($this->accepted());
        $limiter->expects(self::once())->method('reset');

        $manager = new JwtTokenManager(self::SECRET, FrozenClock::at('2026-07-09 12:00:00'), 3600);
        $controller = new AuthController($users, $hasher, $manager, $this->factory($limiter));

        $response = $controller->login($this->jsonRequest(['email' => 'admin@leaseweb.test', 'password' => 'secret']));
        $body = $this->json($response);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertCount(3, explode('.', $body['token']));
        self::assertSame(3600, $body['expiresIn']);
        self::assertSame('admin@leaseweb.test', $body['user']['email']);
        self::assertContains('ROLE_ADMIN', $body['user']['roles']);
        self::assertSame('admin@leaseweb.test', $manager->decode($body['token'])['sub']);
    }

    public function testLoginRejectsEmptyCredentialsWithoutConsumingTheLimiter(): void
    {
        $factory = $this->createMock(RateLimiterFactoryInterface::class);
        $factory->expects(self::never())->method('create');

        $controller = new AuthController(
            $this->createMock(UserRepository::class),
            $this->createMock(UserPasswordHasherInterface::class),
            new JwtTokenManager(self::SECRET, FrozenClock::at('2026-07-09 12:00:00'), 3600),
            $factory,
        );

        $response = $controller->login($this->jsonRequest(['email' => '', 'password' => '']));

        self::assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        self::assertSame('invalid_request', $this->json($response)['error']);
    }

    public function testLoginRejectsANonObjectBody(): void
    {
        $controller = $this->controllerWithLimiter($this->accepted());

        $response = $controller->login($this->rawRequest('123'));

        self::assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        self::assertSame('invalid_request', $this->json($response)['error']);
    }

    public function testLoginReturnsUnauthorizedWhenTheUserIsUnknown(): void
    {
        $users = $this->createMock(UserRepository::class);
        $users->method('findOneByEmail')->willReturn(null);

        $limiter = $this->createMock(LimiterInterface::class);
        $limiter->method('consume')->willReturn($this->accepted());
        $limiter->expects(self::never())->method('reset');

        $controller = new AuthController(
            $users,
            $this->createMock(UserPasswordHasherInterface::class),
            new JwtTokenManager(self::SECRET, FrozenClock::at('2026-07-09 12:00:00'), 3600),
            $this->factory($limiter),
        );

        $response = $controller->login($this->jsonRequest(['email' => 'ghost@leaseweb.test', 'password' => 'secret']));

        self::assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
        self::assertSame('invalid_credentials', $this->json($response)['error']);
    }

    public function testLoginReturnsUnauthorizedWhenThePasswordIsWrong(): void
    {
        $user = Fixtures::adminUser('admin@leaseweb.test');

        $users = $this->createMock(UserRepository::class);
        $users->method('findOneByEmail')->willReturn($user);

        $hasher = $this->createMock(UserPasswordHasherInterface::class);
        $hasher->method('isPasswordValid')->willReturn(false);

        $limiter = $this->createMock(LimiterInterface::class);
        $limiter->method('consume')->willReturn($this->accepted());
        $limiter->expects(self::never())->method('reset');

        $controller = new AuthController(
            $users,
            $hasher,
            new JwtTokenManager(self::SECRET, FrozenClock::at('2026-07-09 12:00:00'), 3600),
            $this->factory($limiter),
        );

        $response = $controller->login($this->jsonRequest(['email' => 'admin@leaseweb.test', 'password' => 'wrong']));

        self::assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
        self::assertSame('invalid_credentials', $this->json($response)['error']);
    }

    public function testLoginIsRateLimited(): void
    {
        $rejected = new RateLimit(0, (new \DateTimeImmutable())->modify('+60 seconds'), false, 5);
        $controller = $this->controllerWithLimiter($rejected);

        $response = $controller->login($this->jsonRequest(['email' => 'admin@leaseweb.test', 'password' => 'secret']));

        self::assertSame(Response::HTTP_TOO_MANY_REQUESTS, $response->getStatusCode());
        self::assertSame('too_many_attempts', $this->json($response)['error']);
        self::assertTrue($response->headers->has('Retry-After'));
        self::assertGreaterThanOrEqual(1, (int) $response->headers->get('Retry-After'));
    }

    public function testMeReturnsTheAuthenticatedUser(): void
    {
        $user = Fixtures::adminUser('admin@leaseweb.test');

        $controller = new AuthController(
            $this->createMock(UserRepository::class),
            $this->createMock(UserPasswordHasherInterface::class),
            new JwtTokenManager(self::SECRET, FrozenClock::at('2026-07-09 12:00:00'), 3600),
            $this->createMock(RateLimiterFactoryInterface::class),
        );

        $tokenStorage = new TokenStorage();
        $tokenStorage->setToken(new UsernamePasswordToken($user, 'api', $user->getRoles()));
        $container = new Container();
        $container->set('security.token_storage', $tokenStorage);
        $controller->setContainer($container);

        $response = $controller->me();
        $body = $this->json($response);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertSame('admin@leaseweb.test', $body['email']);
        self::assertContains('ROLE_ADMIN', $body['roles']);
    }

    private function controllerWithLimiter(RateLimit $rateLimit): AuthController
    {
        $user = Fixtures::adminUser('admin@leaseweb.test');

        $users = $this->createMock(UserRepository::class);
        $users->method('findOneByEmail')->willReturn($user);

        $hasher = $this->createMock(UserPasswordHasherInterface::class);
        $hasher->method('isPasswordValid')->willReturn(true);

        $limiter = $this->createMock(LimiterInterface::class);
        $limiter->method('consume')->willReturn($rateLimit);

        return new AuthController(
            $users,
            $hasher,
            new JwtTokenManager(self::SECRET, FrozenClock::at('2026-07-09 12:00:00'), 3600),
            $this->factory($limiter),
        );
    }

    private function accepted(): RateLimit
    {
        return new RateLimit(4, new \DateTimeImmutable('2026-07-09 12:00:00'), true, 5);
    }

    private function factory(LimiterInterface $limiter): RateLimiterFactoryInterface
    {
        $factory = $this->createMock(RateLimiterFactoryInterface::class);
        $factory->method('create')->willReturn($limiter);

        return $factory;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function jsonRequest(array $payload): Request
    {
        return $this->rawRequest(json_encode($payload, JSON_THROW_ON_ERROR));
    }

    private function rawRequest(string $body): Request
    {
        return Request::create('/api/auth/login', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], $body);
    }

    /**
     * @return array<string, mixed>
     */
    private function json(Response $response): array
    {
        return json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
    }
}
