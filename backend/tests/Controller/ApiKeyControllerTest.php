<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Controller\ApiKeyController;
use App\Entity\ApiKey;
use App\Repository\ApiKeyRepository;
use App\Security\ApiKeyGenerator;
use App\Tests\Support\Fixtures;
use App\Tests\Support\FrozenClock;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class ApiKeyControllerTest extends TestCase
{
    public function testIndexListsKeysNewestFirstWithoutTheToken(): void
    {
        $apiKeys = $this->createMock(ApiKeyRepository::class);
        $apiKeys->method('findAllNewestFirst')->willReturn([
            Fixtures::apiKey(2, 'Grafana', 'lsw_22222222', new \DateTimeImmutable('2026-07-09T11:00:00+00:00')),
            Fixtures::apiKey(1, 'CI', 'lsw_11111111', new \DateTimeImmutable('2026-07-08T09:00:00+00:00')),
        ]);

        $response = $this->controller($apiKeys)->index();

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertSame([
            ['id' => 2, 'name' => 'Grafana', 'prefix' => 'lsw_22222222', 'createdAt' => '2026-07-09T11:00:00+00:00'],
            ['id' => 1, 'name' => 'CI', 'prefix' => 'lsw_11111111', 'createdAt' => '2026-07-08T09:00:00+00:00'],
        ], $this->json($response));
    }

    public function testCreatePersistsAKeyAndReturnsThePlaintextTokenOnce(): void
    {
        $clock = FrozenClock::at('2026-07-09T12:00:00+00:00');

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('persist')->with(self::isInstanceOf(ApiKey::class));
        $entityManager->expects(self::once())->method('flush');

        $controller = new ApiKeyController(
            $this->createMock(ApiKeyRepository::class),
            new ApiKeyGenerator(),
            $entityManager,
            $clock,
        );

        $response = $controller->create($this->jsonRequest(['name' => 'CI pipeline']));
        $body = $this->json($response);

        self::assertSame(Response::HTTP_CREATED, $response->getStatusCode());
        self::assertSame('CI pipeline', $body['name']);
        self::assertNull($body['id']);
        self::assertSame($clock->now()->format(\DateTimeInterface::ATOM), $body['createdAt']);
        self::assertStringStartsWith(ApiKeyGenerator::PREFIX, $body['token']);
        self::assertSame(68, \strlen($body['token']));
        self::assertSame(substr($body['token'], 0, 12), $body['prefix']);
    }

    public function testCreateRejectsAMalformedBody(): void
    {
        $response = $this->createController()->create($this->rawRequest('"just-a-string"'));

        self::assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        self::assertSame('invalid_request', $this->json($response)['error']);
    }

    public function testCreateRejectsAnEmptyName(): void
    {
        $response = $this->createController()->create($this->jsonRequest(['name' => '   ']));

        self::assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $response->getStatusCode());
        self::assertSame('invalid_request', $this->json($response)['error']);
    }

    public function testCreateRejectsAMissingName(): void
    {
        $response = $this->createController()->create($this->jsonRequest(['label' => 'nope']));

        self::assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $response->getStatusCode());
        self::assertSame('invalid_request', $this->json($response)['error']);
    }

    public function testCreateRejectsANameThatIsTooLong(): void
    {
        $response = $this->createController()->create($this->jsonRequest(['name' => str_repeat('x', 101)]));

        self::assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $response->getStatusCode());
        self::assertSame('invalid_request', $this->json($response)['error']);
    }

    public function testDeleteRemovesAnExistingKey(): void
    {
        $key = Fixtures::apiKey(5, 'CI', 'lsw_55555555', new \DateTimeImmutable('2026-07-09T12:00:00+00:00'));

        $apiKeys = $this->createMock(ApiKeyRepository::class);
        $apiKeys->method('find')->with(5)->willReturn($key);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('remove')->with($key);
        $entityManager->expects(self::once())->method('flush');

        $controller = new ApiKeyController($apiKeys, new ApiKeyGenerator(), $entityManager, $this->clock());

        $response = $controller->delete(5);

        self::assertSame(Response::HTTP_NO_CONTENT, $response->getStatusCode());
    }

    public function testDeleteReturnsNotFoundForAnUnknownKey(): void
    {
        $apiKeys = $this->createMock(ApiKeyRepository::class);
        $apiKeys->method('find')->with(999)->willReturn(null);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('remove');
        $entityManager->expects(self::never())->method('flush');

        $controller = new ApiKeyController($apiKeys, new ApiKeyGenerator(), $entityManager, $this->clock());

        $response = $controller->delete(999);

        self::assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());
        self::assertSame('not_found', $this->json($response)['error']);
    }

    private function controller(ApiKeyRepository $apiKeys): ApiKeyController
    {
        return new ApiKeyController(
            $apiKeys,
            new ApiKeyGenerator(),
            $this->createMock(EntityManagerInterface::class),
            $this->clock(),
        );
    }

    private function createController(): ApiKeyController
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('persist');
        $entityManager->expects(self::never())->method('flush');

        return new ApiKeyController(
            $this->createMock(ApiKeyRepository::class),
            new ApiKeyGenerator(),
            $entityManager,
            $this->clock(),
        );
    }

    private function clock(): ClockInterface
    {
        return FrozenClock::at('2026-07-09T12:00:00+00:00');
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
        return Request::create('/api/api-keys', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], $body);
    }

    private function json(Response $response): mixed
    {
        return json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
    }
}
