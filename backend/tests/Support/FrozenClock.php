<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Psr\Clock\ClockInterface;

/**
 * A clock fixed to a single instant, so time-dependent behaviour (token
 * lifetimes, created-at stamps) is deterministic in tests.
 */
final class FrozenClock implements ClockInterface
{
    public function __construct(private readonly \DateTimeImmutable $now)
    {
    }

    public static function at(string $time): self
    {
        return new self(new \DateTimeImmutable($time));
    }

    public function now(): \DateTimeImmutable
    {
        return $this->now;
    }
}
