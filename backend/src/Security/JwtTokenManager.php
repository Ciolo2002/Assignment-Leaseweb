<?php

namespace App\Security;

use App\Entity\User;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Signer\Hmac\Sha256;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Token\RegisteredClaims;
use Lcobucci\JWT\UnencryptedToken;
use Lcobucci\JWT\Validation\Constraint\SignedWith;
use Lcobucci\JWT\Validation\Constraint\StrictValidAt;
use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Issues and validates the JSON Web Tokens used to authenticate the admin UI.
 *
 * Tokens are signed with a symmetric key (HS256) via lcobucci/jwt. Every token
 * carries an absolute expiry; the sliding "one hour of inactivity" behaviour is
 * handled by re-issuing a fresh token on each authenticated request (see
 * TokenRefreshListener).
 */
final class JwtTokenManager
{
    private readonly Configuration $config;

    public function __construct(
        #[Autowire('%env(JWT_SECRET)%')]
        string $secret,
        private readonly ClockInterface $clock,
        #[Autowire('%env(int:JWT_TTL)%')]
        private readonly int $ttl = 3600,
    ) {
        $this->config = Configuration::forSymmetricSigner(
            new Sha256(),
            InMemory::plainText($secret),
        );
    }

    public function create(User $user): string
    {
        $now = $this->clock->now();

        return $this->config->builder()
            ->relatedTo($user->getUserIdentifier())
            ->withClaim('roles', $user->getRoles())
            ->issuedAt($now)
            ->canOnlyBeUsedAfter($now)
            ->expiresAt($now->modify(sprintf('+%d seconds', $this->ttl)))
            ->getToken($this->config->signer(), $this->config->signingKey())
            ->toString();
    }

    /**
     * @return array{sub: string, roles: string[], iat: int, exp: int}
     *
     * @throws \Lcobucci\JWT\Validation\RequiredConstraintsViolated when the signature or expiry check fails
     */
    public function decode(string $token): array
    {
        $parsed = $this->config->parser()->parse($token);

        if (!$parsed instanceof UnencryptedToken) {
            throw new \RuntimeException('Unexpected token type.');
        }

        $this->config->validator()->assert(
            $parsed,
            new SignedWith($this->config->signer(), $this->config->verificationKey()),
            new StrictValidAt($this->clock),
        );

        $claims = $parsed->claims();

        /** @var \DateTimeImmutable $issuedAt */
        $issuedAt = $claims->get(RegisteredClaims::ISSUED_AT);
        /** @var \DateTimeImmutable $expiresAt */
        $expiresAt = $claims->get(RegisteredClaims::EXPIRATION_TIME);

        return [
            'sub' => (string) $claims->get(RegisteredClaims::SUBJECT, ''),
            'roles' => (array) $claims->get('roles', []),
            'iat' => $issuedAt->getTimestamp(),
            'exp' => $expiresAt->getTimestamp(),
        ];
    }

    public function getTtl(): int
    {
        return $this->ttl;
    }
}
