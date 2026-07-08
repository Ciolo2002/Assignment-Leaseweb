<?php

namespace App\Import;

final readonly class ParsedDisk
{
    public function __construct(
        public int $quantity,
        public int $capacityGb,
        public string $type,
    ) {
    }
}
