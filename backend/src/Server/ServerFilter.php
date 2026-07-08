<?php

namespace App\Server;

use Symfony\Component\HttpFoundation\Request;

/**
 * The optional, AND-combined criteria the server list endpoint accepts.
 */
final readonly class ServerFilter
{
    public function __construct(
        public ?int $storageMinGb = null,
        public ?int $storageMaxGb = null,
        public ?int $ramMinGb = null,
        public ?int $ramMaxGb = null,
        public ?string $diskType = null,
        public ?int $datacenterId = null,
    ) {
    }

    public static function fromRequest(Request $request): self
    {
        $query = $request->query;

        return new self(
            self::int($query->get('storageMin')),
            self::int($query->get('storageMax')),
            self::int($query->get('ramMin')),
            self::int($query->get('ramMax')),
            self::string($query->get('diskType')),
            self::int($query->get('datacenter')),
        );
    }

    private static function int(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }

    private static function string(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : '';

        return '' !== $value ? $value : null;
    }
}
