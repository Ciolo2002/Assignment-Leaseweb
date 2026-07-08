<?php

namespace App\Security;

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
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

/**
 * Stateless authenticator for the admin API: it trusts a valid bearer JWT and
 * resolves the matching user through the configured user provider.
 */
class JwtAuthenticator extends AbstractAuthenticator implements AuthenticationEntryPointInterface
{
    public function __construct(private readonly JwtTokenManager $tokenManager)
    {
    }

    public function supports(Request $request): ?bool
    {
        if (str_starts_with($request->getPathInfo(), '/api/auth/')) {
            return false;
        }

        $header = (string) $request->headers->get('Authorization', '');

        // API keys are bearer tokens too; ApiKeyAuthenticator handles those.
        return str_starts_with($header, 'Bearer ') && !str_starts_with($header, 'Bearer '.ApiKeyGenerator::PREFIX);
    }

    public function authenticate(Request $request): Passport
    {
        $token = substr((string) $request->headers->get('Authorization', ''), 7);

        if ('' === trim($token)) {
            throw new CustomUserMessageAuthenticationException('Missing authentication token.');
        }

        try {
            $payload = $this->tokenManager->decode($token);
        } catch (\Throwable) {
            throw new CustomUserMessageAuthenticationException('Invalid or expired authentication token.');
        }

        $identifier = isset($payload['sub']) ? (string) $payload['sub'] : '';

        if ('' === $identifier) {
            throw new CustomUserMessageAuthenticationException('Invalid authentication token.');
        }

        return new SelfValidatingPassport(new UserBadge($identifier));
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        return null;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        return $this->unauthorized($exception->getMessageKey());
    }

    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        return $this->unauthorized('Authentication required.');
    }

    private function unauthorized(string $message): JsonResponse
    {
        return new JsonResponse([
            'error' => 'unauthorized',
            'message' => $message,
        ], Response::HTTP_UNAUTHORIZED);
    }
}