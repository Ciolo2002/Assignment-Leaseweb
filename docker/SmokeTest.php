<?php

declare(strict_types=1);

namespace App\Tests;

use PHPUnit\Framework\TestCase;

/**
 * Minimal smoke test so the prod build has at least one test to gate on.
 * Replace/extend with real tests as the API gets implemented.
 */
final class SmokeTest extends TestCase
{
    public function testKernelClassExists(): void
    {
        self::assertTrue(class_exists(\App\Kernel::class));
    }
}
