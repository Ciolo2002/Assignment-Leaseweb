<?php

namespace App\Import;

/**
 * Turns the raw first five columns of a spreadsheet row into a structured value
 * object. It only interprets text; persistence and lookups are the importer's job.
 */
final class ServerRowParser
{
    private const GB_PER_TB_RAM = 1024;
    private const GB_PER_TB_DISK = 1000;

    /**
     * @param array<int, mixed> $cells
     */
    public function parse(array $cells): ParsedServerRow
    {
        [$manufacturer, $modelName, $modelCode] = $this->parseModel($this->cell($cells, 0, 'model'));
        [$ramCapacity, $ramType] = $this->parseRam($this->cell($cells, 1, 'RAM'));
        $disks = $this->parseDisks($this->cell($cells, 2, 'disks'));
        [$cityCode, $datacenterCode] = $this->parseLocation($this->cell($cells, 3, 'location'));
        [$currencySymbol, $price] = $this->parsePrice($this->cell($cells, 4, 'price'));

        return new ParsedServerRow(
            $manufacturer,
            $modelName,
            $modelCode,
            $ramCapacity,
            $ramType,
            $disks,
            $cityCode,
            $datacenterCode,
            $currencySymbol,
            $price,
        );
    }

    /**
     * @param array<int, mixed> $cells
     */
    private function cell(array $cells, int $index, string $label): string
    {
        $value = isset($cells[$index]) ? trim((string) $cells[$index]) : '';

        if ('' === $value) {
            throw new \RuntimeException(sprintf('missing %s.', $label));
        }

        return $value;
    }

    /**
     * @return array{string, string, string} manufacturer, model name, model code
     */
    private function parseModel(string $value): array
    {
        $tokens = preg_split('/\s+/', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if (count($tokens) < 2) {
            throw new \RuntimeException(sprintf('cannot parse model "%s".', $value));
        }

        $manufacturer = array_shift($tokens);
        $code = array_pop($tokens);
        $name = implode(' ', $tokens);

        return [$manufacturer, '' !== $name ? $name : $code, $code];
    }

    /**
     * @return array{int, string} capacity in GB, RAM type
     */
    private function parseRam(string $value): array
    {
        foreach ([self::GB_PER_TB_RAM => 'TB', 1 => 'GB'] as $factor => $unit) {
            if (!str_contains($value, $unit)) {
                continue;
            }

            [$left, $right] = array_pad(explode($unit, $value, 2), 2, '');
            $capacity = (int) trim($left);
            $type = trim($right);

            if ($capacity > 0 && '' !== $type) {
                return [$capacity * $factor, $type];
            }
        }

        throw new \RuntimeException(sprintf('cannot parse RAM "%s".', $value));
    }

    /**
     * @return ParsedDisk[]
     */
    private function parseDisks(string $value): array
    {
        $disks = [];

        foreach (preg_split('/\r\n|\r|\n/', $value) ?: [] as $line) {
            $line = trim($line);

            if ('' === $line) {
                continue;
            }

            if (!preg_match('/^(\d+)\s*x\s*(\d+)\s*(GB|TB)\s*(.+)$/i', $line, $matches)) {
                throw new \RuntimeException(sprintf('cannot parse disk "%s".', $line));
            }

            $capacity = (int) $matches[2];
            if (0 === strcasecmp($matches[3], 'TB')) {
                $capacity *= self::GB_PER_TB_DISK;
            }

            $disks[] = new ParsedDisk((int) $matches[1], $capacity, trim($matches[4]));
        }

        if ([] === $disks) {
            throw new \RuntimeException('no disks found.');
        }

        return $disks;
    }

    /**
     * @return array{string, int} city code, datacenter code
     */
    private function parseLocation(string $value): array
    {
        if (!str_contains($value, '-')) {
            throw new \RuntimeException(sprintf('cannot parse location "%s".', $value));
        }

        [$left, $right] = array_pad(explode('-', $value, 2), 2, '');
        $left = trim($left);

        if (strlen($left) < 3) {
            throw new \RuntimeException(sprintf('cannot parse location "%s".', $value));
        }

        return [strtoupper(substr($left, -3)), (int) trim($right)];
    }

    /**
     * @return array{string, string} currency symbol, price
     */
    private function parsePrice(string $value): array
    {
        if (!preg_match('/^(\D+?)\s*(\d+(?:\.\d+)?)$/u', $value, $matches)) {
            throw new \RuntimeException(sprintf('cannot parse price "%s".', $value));
        }

        return [trim($matches[1]), number_format((float) $matches[2], 2, '.', '')];
    }
}
