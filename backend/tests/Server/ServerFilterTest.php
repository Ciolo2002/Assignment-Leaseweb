<?php

declare(strict_types=1);

namespace App\Tests\Server;

use App\Server\ServerFilter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class ServerFilterTest extends TestCase
{
    public function testAnEmptyRequestProducesNoCriteria(): void
    {
        $filter = ServerFilter::fromRequest(Request::create('/api/servers'));

        self::assertNull($filter->storageMinGb);
        self::assertNull($filter->storageMaxGb);
        self::assertSame([], $filter->ramValues);
        self::assertSame([], $filter->diskTypes);
        self::assertNull($filter->datacenterId);
    }

    public function testParsesEveryCriterion(): void
    {
        $filter = ServerFilter::fromRequest(Request::create('/api/servers', 'GET', [
            'storageMin' => '500',
            'storageMax' => '4000',
            'ram' => '8,16,32',
            'diskType' => 'SSD,SATA2',
            'datacenter' => '3',
        ]));

        self::assertSame(500, $filter->storageMinGb);
        self::assertSame(4000, $filter->storageMaxGb);
        self::assertSame([8, 16, 32], $filter->ramValues);
        self::assertSame(['SSD', 'SATA2'], $filter->diskTypes);
        self::assertSame(3, $filter->datacenterId);
    }

    public function testNonNumericRangeValuesAreIgnored(): void
    {
        $filter = ServerFilter::fromRequest(Request::create('/api/servers', 'GET', [
            'storageMin' => 'abc',
            'storageMax' => '',
            'datacenter' => 'x',
        ]));

        self::assertNull($filter->storageMinGb);
        self::assertNull($filter->storageMaxGb);
        self::assertNull($filter->datacenterId);
    }

    public function testDropsEmptyAndNonNumericRamEntries(): void
    {
        $filter = ServerFilter::fromRequest(Request::create('/api/servers', 'GET', [
            'ram' => '8, ,16,foo, 32 ',
        ]));

        self::assertSame([8, 16, 32], $filter->ramValues);
    }

    public function testTrimsAndDropsEmptyDiskTypes(): void
    {
        $filter = ServerFilter::fromRequest(Request::create('/api/servers', 'GET', [
            'diskType' => ' SSD , ,SATA2,',
        ]));

        self::assertSame(['SSD', 'SATA2'], $filter->diskTypes);
    }
}
