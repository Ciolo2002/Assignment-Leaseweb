<?php

namespace App\Import;

final readonly class ParsedServerRow
{
    /**
     * @param ParsedDisk[] $disks
     */
    public function __construct(
        public string $manufacturerName,
        public string $modelName,
        public string $modelCode,
        public int $ramCapacityGb,
        public string $ramType,
        public array $disks,
        public string $cityCode,
        public int $datacenterCode,
        public string $currencySymbol,
        public string $price,
    ) {
    }
}
