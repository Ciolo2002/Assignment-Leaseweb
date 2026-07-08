<?php

namespace App\Server;

use Symfony\Component\HttpFoundation\Request;

/**
 * The optional, AND-combined criteria the server list endpoint accepts. Storage
 * is a range; RAM and disk type are sets matched with OR; datacenter is a single
 * value.
 */
final readonly class ServerFilter
{
    /**
     * @param int[]    $ramValues
     * @param string[] $diskTypes
     */
    public function __construct(
        public ?int $storageMinGb = null,
        public ?int $storageMaxGb = null,
        public array $ramValues = [],
        public array $diskTypes = [],
        public ?int $datacenterId = null,
    ) {
    }

    public static function fromRequest(Request $request): self
    {
        $query = $request->query;

        return new self(
            self::int($query->get('storageMin')),
            self::int($query->get('storageMax')),
            self::intList($query->get('ram')),
            self::stringList($query->get('diskType')),
            self::int($query->get('datacenter')),
        );
    }

    private static function int(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }

    /**
     * @return int[]
     */
    private static function intList(mixed $value): array
    {
        $values = [];

        foreach (self::stringList($value) as $item) {
            if (is_numeric($item)) {
                $values[] = (int) $item;
            }
        }

        return $values;
    }

    /**
     * @return string[]
     */
    private static function stringList(mixed $value): array
    {
        if (!is_string($value) || '' === trim($value)) {
            return [];
        }

        $items = [];

        foreach (explode(',', $value) as $part) {
            $part = trim($part);

            if ('' !== $part) {
                $items[] = $part;
            }
        }

        return $items;
    }
}
