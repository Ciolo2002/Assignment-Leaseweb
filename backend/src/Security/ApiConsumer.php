<?php

namespace App\Security;

use Symfony\Component\Security\Core\User\UserInterface;

/**
 * The identity granted to a request authenticated with an API key. API
 * consumers are not application users; they only carry the ROLE_API grant.
 */
final class ApiConsumer implements UserInterface
{
    public function __construct(private readonly string $identifier)
    {
    }

    /**
     * @return string[]
     */
    public function getRoles(): array
    {
        return ['ROLE_API'];
    }

    public function getUserIdentifier(): string
    {
        return $this->identifier;
    }

    public function eraseCredentials(): void
    {
    }
}
