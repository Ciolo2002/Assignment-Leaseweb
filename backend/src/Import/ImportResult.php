<?php

namespace App\Import;

final class ImportResult
{
    private int $imported = 0;

    /**
     * @var string[]
     */
    private array $errors = [];

    public function recordImported(): void
    {
        ++$this->imported;
    }

    public function recordError(int $rowNumber, string $reason): void
    {
        $this->errors[] = sprintf('Row %d: %s', $rowNumber, $reason);
    }

    /**
     * @return array{imported: int, skipped: int, errors: string[]}
     */
    public function toArray(): array
    {
        return [
            'imported' => $this->imported,
            'skipped' => count($this->errors),
            'errors' => $this->errors,
        ];
    }
}
