<?php

declare(strict_types=1);

namespace App\Features\Reporting\Support;

use App\Features\Reporting\DTOs\ReportTable;
use RuntimeException;

final readonly class JsonReportWriter implements ReportWriter
{
    private const int FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;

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
        $this->put($handle, '{"report":'.json_encode($table->title, self::FLAGS).',"state":'.json_encode($table->status(), self::FLAGS).',"rows":[');

        $count = 0;

        foreach ($table->rows as $row) {
            $this->put($handle, ($count === 0 ? '' : ',').json_encode($this->record($table, $row), self::FLAGS));
            $count++;
        }

        $this->put($handle, '],"notes":'.json_encode($table->notes, self::FLAGS).'}');

        return $count;
    }

    /**
     * @param  list<int|float|string|null>  $row
     * @return array<string, int|float|string|null>
     */
    private function record(ReportTable $table, array $row): array
    {
        $record = [];

        foreach ($table->columns as $index => $column) {
            $record[$column] = $row[$index] ?? null;
        }

        return [...$record, 'state' => $table->status()];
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
