<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Security\JwtTokenManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

class AuthController extends AbstractController
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly JwtTokenManager $tokenManager,
        #[Autowire(service: 'limiter.login')]
        private readonly RateLimiterFactoryInterface $loginLimiter,
    ) {
    }

    #[Route('/api/auth/login', name: 'api_auth_login', methods: ['POST'])]
    public function login(Request $request): JsonResponse
    {
        $payload = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);

        if (!is_array($payload)) {
            return $this->error('invalid_request', 'Malformed request body.', Response::HTTP_BAD_REQUEST);
        }

        $email = is_string($payload['email'] ?? null) ? trim($payload['email']) : '';
        $password = is_string($payload['password'] ?? null) ? $payload['password'] : '';

        if ('' === $email || '' === $password) {
            return $this->error('invalid_request', 'Email and password are required.', Response::HTTP_BAD_REQUEST);
        }

        $limiter = $this->loginLimiter->create($request->getClientIp() . '|' . strtolower($email));
        $limit = $limiter->consume();

        if (!$limit->isAccepted()) {
            $retryAfter = max(1, $limit->getRetryAfter()->getTimestamp() - time());

            return $this->error(
                'too_many_attempts',
                'Too many failed attempts. Please try again later.',
                Response::HTTP_TOO_MANY_REQUESTS,
                ['Retry-After' => (string) $retryAfter],
            );
        }

        $user = $this->users->findOneByEmail($email);

        if (!$user instanceof User || !$this->passwordHasher->isPasswordValid($user, $password)) {
            // Same response whether the account is missing or the password is
            // wrong, so the endpoint cannot be used to enumerate accounts.
            return $this->error('invalid_credentials', 'Invalid email or password.', Response::HTTP_UNAUTHORIZED);
        }

        $limiter->reset();

        return new JsonResponse([
            'token' => $this->tokenManager->create($user),
            'expiresIn' => $this->tokenManager->getTtl(),
            'user' => [
                'email' => $user->getEmail(),
                'roles' => $user->getRoles(),
            ],
        ]);
    }

    #[Route('/api/me', name: 'api_me', methods: ['GET'])]
    public function me(): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();

        return new JsonResponse([
            'email' => $user->getEmail(),
            'roles' => $user->getRoles(),
        ]);
    }

    /**
     * @param array<string, string> $headers
     */
    private function error(string $code, string $message, int $status, array $headers = []): JsonResponse
    {
        return new JsonResponse([
            'error' => $code,
            'message' => $message,
        ], $status, $headers);
    }
}