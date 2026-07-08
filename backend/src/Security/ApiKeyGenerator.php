<?php

namespace App\Security;

/**
 * Mints opaque API keys and derives the deterministic hash used to look them
 * up on authenticated requests. Keys are never stored in plaintext, so the
 * same hashing must be applied to an incoming token to find its record.
 */
final class ApiKeyGenerator
{
    private const PREFIX = 'lsw_';
    private const PREFIX_LENGTH = 12;
    private const RANDOM_BYTES = 32;

    public function generate(): GeneratedApiKey
    {
        $plainToken = self::PREFIX.bin2hex(random_bytes(self::RANDOM_BYTES));

        return new GeneratedApiKey(
            $plainToken,
            $this->hash($plainToken),
            substr($plainToken, 0, self::PREFIX_LENGTH),
        );
    }

    public function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
