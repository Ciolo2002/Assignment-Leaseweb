<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Security\ApiKeyGenerator;
use PHPUnit\Framework\TestCase;

final class ApiKeyGeneratorTest extends TestCase
{
    public function testGeneratesAPrefixedToken(): void
    {
        $generated = (new ApiKeyGenerator())->generate();

        self::assertStringStartsWith(ApiKeyGenerator::PREFIX, $generated->plainToken);
        // "lsw_" + 32 random bytes rendered as 64 hex characters.
        self::assertSame(4 + 64, \strlen($generated->plainToken));
    }

    public function testPrefixIsTheFirstTwelveCharacters(): void
    {
        $generated = (new ApiKeyGenerator())->generate();

        self::assertSame(12, \strlen($generated->prefix));
        self::assertSame(substr($generated->plainToken, 0, 12), $generated->prefix);
    }

    public function testHashMatchesSha256OfTheToken(): void
    {
        $generator = new ApiKeyGenerator();
        $generated = $generator->generate();

        self::assertSame(hash('sha256', $generated->plainToken), $generated->hash);
        self::assertSame($generated->hash, $generator->hash($generated->plainToken));
    }

    public function testEachTokenIsUnique(): void
    {
        $generator = new ApiKeyGenerator();

        self::assertNotSame($generator->generate()->plainToken, $generator->generate()->plainToken);
    }
}
