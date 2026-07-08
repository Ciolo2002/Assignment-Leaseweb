<?php

namespace App\Security;

use App\Repository\ApiKeyRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

/**
 * Authenticates API consumers that present an opaque API key as a bearer token.
 * The key is hashed and matched against the stored hash; a match grants
 * ROLE_API. Login routes and JWT bearer tokens are handled elsewhere.
 */
final class ApiKeyAuthenticator extends AbstractAuthenticator
{
    private const HEADER_PREFIX = 'Bearer ';

    public function __construct(
        private readonly ApiKeyRepository $apiKeys,
        private readonly ApiKeyGenerator $generator,
    ) {
    }

    public function supports(Request $request): ?bool
    {
        if (str_starts_with($request->getPathInfo(), '/api/auth/')) {
            return false;
        }

        return str_starts_with(
            (string) $request->headers->get('Authorization', ''),
            self::HEADER_PREFIX.ApiKeyGenerator::PREFIX,
        );
    }

    public function authenticate(Request $request): Passport
    {
        $token = substr((string) $request->headers->get('Authorization', ''), strlen(self::HEADER_PREFIX));
        $apiKey = $this->apiKeys->findOneByTokenHash($this->generator->hash($token));

        if (null === $apiKey) {
            throw new CustomUserMessageAuthenticationException('Invalid API key.');
        }

        $identifier = 'api-key-'.$apiKey->getId();

        return new SelfValidatingPassport(
            new UserBadge($identifier, static fn (string $id): ApiConsumer => new ApiConsumer($id)),
        );
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        return null;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        return new JsonResponse([
            'error' => 'unauthorized',
            'message' => $exception->getMessageKey(),
        ], Response::HTTP_UNAUTHORIZED);
    }
}
