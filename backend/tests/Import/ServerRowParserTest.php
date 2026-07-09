<?php

declare(strict_types=1);

namespace App\Tests\Import;

use App\Import\ServerRowParser;
use PHPUnit\Framework\TestCase;

final class ServerRowParserTest extends TestCase
{
    public function testParsesAWellFormedRow(): void
    {
        $row = (new ServerRowParser())->parse([
            'Dell PowerEdge R210',
            '16GB DDR3',
            "2x2TB SATA2\n1x500GB SSD",
            'AMS-01',
            '€89.99',
        ]);

        self::assertSame('Dell', $row->manufacturerName);
        self::assertSame('PowerEdge', $row->modelName);
        self::assertSame('R210', $row->modelCode);
        self::assertSame(16, $row->ramCapacityGb);
        self::assertSame('DDR3', $row->ramType);
        self::assertSame('AMS', $row->cityCode);
        self::assertSame(1, $row->datacenterCode);
        self::assertSame('€', $row->currencySymbol);
        self::assertSame('89.99', $row->price);

        self::assertCount(2, $row->disks);
        self::assertSame(2, $row->disks[0]->quantity);
        self::assertSame(2000, $row->disks[0]->capacityGb); // 2 TB rendered in GB (x1000)
        self::assertSame('SATA2', $row->disks[0]->type);
        self::assertSame(1, $row->disks[1]->quantity);
        self::assertSame(500, $row->disks[1]->capacityGb);
        self::assertSame('SSD', $row->disks[1]->type);
    }

    public function testTerabyteRamIsConvertedToGigabytes(): void
    {
        $row = (new ServerRowParser())->parse([
            'HP DL180 G6',
            '1TB DDR4',
            '4x1TB SATA2',
            'SFO-02',
            '$1200',
        ]);

        self::assertSame(1024, $row->ramCapacityGb); // 1 TB RAM = 1024 GB
        self::assertSame('$', $row->currencySymbol);
        self::assertSame('1200.00', $row->price);
        self::assertSame(2, $row->datacenterCode);
        self::assertSame('SFO', $row->cityCode);
    }

    public function testFailsWhenAColumnIsMissing(): void
    {
        $this->expectExceptionMessage('missing RAM.');
        (new ServerRowParser())->parse(['Dell PowerEdge R210']);
    }

    public function testFailsOnAnUnparseableModel(): void
    {
        $this->expectExceptionMessage('cannot parse model');
        (new ServerRowParser())->parse(['Dell', '16GB DDR3', '1x1TB SSD', 'AMS-01', '€10.00']);
    }

    public function testFailsOnAnUnparseableRam(): void
    {
        $this->expectExceptionMessage('cannot parse RAM');
        (new ServerRowParser())->parse(['Dell PowerEdge R210', 'lots', '1x1TB SSD', 'AMS-01', '€10.00']);
    }

    public function testFailsOnAnUnparseableDisk(): void
    {
        $this->expectExceptionMessage('cannot parse disk');
        (new ServerRowParser())->parse(['Dell PowerEdge R210', '16GB DDR3', 'a big drive', 'AMS-01', '€10.00']);
    }

    public function testFailsOnAnUnparseableLocation(): void
    {
        $this->expectExceptionMessage('cannot parse location');
        (new ServerRowParser())->parse(['Dell PowerEdge R210', '16GB DDR3', '1x1TB SSD', 'AM', '€10.00']);
    }

    public function testFailsOnAnUnparseablePrice(): void
    {
        $this->expectExceptionMessage('cannot parse price');
        (new ServerRowParser())->parse(['Dell PowerEdge R210', '16GB DDR3', '1x1TB SSD', 'AMS-01', 'free']);
    }
}
