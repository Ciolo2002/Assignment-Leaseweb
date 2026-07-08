<?php

namespace App\Controller;

use App\Entity\ApiKey;
use App\Repository\ApiKeyRepository;
use App\Security\ApiKeyGenerator;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/api-keys')]
class ApiKeyController extends AbstractController
{
    private const MAX_NAME_LENGTH = 100;

    public function __construct(
        private readonly ApiKeyRepository $apiKeys,
        private readonly ApiKeyGenerator $generator,
        private readonly EntityManagerInterface $entityManager,
        private readonly ClockInterface $clock,
    ) {
    }

    #[Route('', name: 'api_api_keys_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $keys = array_map(
            fn (ApiKey $key): array => $this->present($key),
            $this->apiKeys->findAllNewestFirst(),
        );

        return new JsonResponse($keys);
    }

    #[Route('', name: 'api_api_keys_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);

        if (!is_array($payload)) {
            return $this->error('invalid_request', 'Malformed request body.', Response::HTTP_BAD_REQUEST);
        }

        $name = is_string($payload['name'] ?? null) ? trim($payload['name']) : '';

        if ('' === $name) {
            return $this->error('invalid_request', 'A name is required.', Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if (mb_strlen($name) > self::MAX_NAME_LENGTH) {
            return $this->error('invalid_request', sprintf('The name must not exceed %d characters.', self::MAX_NAME_LENGTH), Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $generated = $this->generator->generate();
        $apiKey = new ApiKey($name, $generated->hash, $generated->prefix, $this->clock->now());

        $this->entityManager->persist($apiKey);
        $this->entityManager->flush();

        // The plaintext token leaves the server only in this response; only its hash is kept.
        return new JsonResponse(
            $this->present($apiKey) + ['token' => $generated->plainToken],
            Response::HTTP_CREATED,
        );
    }

    #[Route('/{id}', name: 'api_api_keys_delete', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    public function delete(int $id): JsonResponse
    {
        $apiKey = $this->apiKeys->find($id);

        if (!$apiKey instanceof ApiKey) {
            return $this->error('not_found', 'API key not found.', Response::HTTP_NOT_FOUND);
        }

        $this->entityManager->remove($apiKey);
        $this->entityManager->flush();

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    /**
     * @return array{id: int|null, name: string, prefix: string, createdAt: string}
     */
    private function present(ApiKey $apiKey): array
    {
        return [
            'id' => $apiKey->getId(),
            'name' => $apiKey->getName(),
            'prefix' => $apiKey->getTokenPrefix(),
            'createdAt' => $apiKey->getCreatedAt()->format(\DateTimeInterface::ATOM),
        ];
    }

    private function error(string $code, string $message, int $status): JsonResponse
    {
        return new JsonResponse([
            'error' => $code,
            'message' => $message,
        ], $status);
    }
}
