<?php

declare(strict_types=1);

namespace App\Features\Reporting\Support;

use App\Features\Reporting\DTOs\ReportTable;
use RuntimeException;

final readonly class CsvReportWriter implements ReportWriter
{
    private const string BYTE_ORDER_MARK = "\xEF\xBB\xBF";

    public function write(ReportTable $table, string $path): int
    {
        $handle = fopen($path, 'wb');

        if ($handle === false) {
            throw new RuntimeException('The export file could not be opened.');
        }

        try {
            return $this->writeRows($handle, $table);
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param  resource  $handle
     */
    private function writeRows($handle, ReportTable $table): int
    {
        $this->put($handle, self::BYTE_ORDER_MARK);
        $this->line($handle, array_map(CellValue::text(...), $table->hasStatusColumn() ? ['Status', ...$table->columns] : $table->columns));

        $count = 0;

        foreach ($table->rows as $row) {
            $cells = array_map(CellValue::text(...), $row);
            $this->line($handle, $table->hasStatusColumn() ? [$table->status(), ...$cells] : $cells);
            $count++;
        }

        if ($count === 0) {
            $this->line($handle, [ReportTable::EMPTY_LINE]);
        }

        foreach ($table->noteRows() as $note) {
            $this->line($handle, array_map(CellValue::text(...), $note));
        }

        return $count;
    }

    /**
     * @param  resource  $handle
     * @param  list<string>  $cells
     */
    private function line($handle, array $cells): void
    {
        if (fputcsv($handle, $cells, ',', '"', '', "\r\n") === false) {
            throw new RuntimeException('The export file could not be written.');
        }
    }

    /**
     * @param  resource  $handle
     */
    private function put($handle, string $bytes): void
    {
        if (fwrite($handle, $bytes) === false) {
            throw new RuntimeException('The export file could not be written.');
        }
    }
}
