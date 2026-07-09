<?php

declare(strict_types=1);

namespace App\Tests\Security;

use App\Security\ApiConsumer;
use PHPUnit\Framework\TestCase;

final class ApiConsumerTest extends TestCase
{
    public function testCarriesOnlyTheApiRole(): void
    {
        self::assertSame(['ROLE_API'], (new ApiConsumer('api-key-1'))->getRoles());
    }

    public function testExposesItsIdentifier(): void
    {
        self::assertSame('api-key-7', (new ApiConsumer('api-key-7'))->getUserIdentifier());
    }
}
