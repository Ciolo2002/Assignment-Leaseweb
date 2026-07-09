<?php

declare(strict_types=1);

namespace App\Tests\Import;

use App\Import\ImportResult;
use PHPUnit\Framework\TestCase;

final class ImportResultTest extends TestCase
{
    public function testCountsImportedAndSkippedRows(): void
    {
        $result = new ImportResult();
        $result->recordImported();
        $result->recordImported();
        $result->recordError(4, 'cannot parse price "free".');

        self::assertSame([
            'imported' => 2,
            'skipped' => 1,
            'errors' => ['Row 4: cannot parse price "free".'],
        ], $result->toArray());
    }

    public function testAFreshResultIsEmpty(): void
    {
        self::assertSame(['imported' => 0, 'skipped' => 0, 'errors' => []], (new ImportResult())->toArray());
    }
}
