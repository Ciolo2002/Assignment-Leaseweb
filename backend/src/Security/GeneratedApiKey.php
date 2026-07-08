<?php

namespace App\Security;

/**
 * The result of minting a new API key: the plaintext token (shown to the
 * client exactly once) together with the values persisted for later lookup.
 */
final readonly class GeneratedApiKey
{
    public function __construct(
        public string $plainToken,
        public string $hash,
        public string $prefix,
    ) {
    }
}
