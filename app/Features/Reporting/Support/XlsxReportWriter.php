<?php

declare(strict_types=1);

namespace App\Features\Reporting\Support;

use App\Features\Reporting\DTOs\ReportTable;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Writer;

final readonly class XlsxReportWriter implements ReportWriter
{
    private const int SHEET_NAME_LENGTH = 31;

    private const array SHEET_NAME_FORBIDDEN = ['\\', '/', '?', '*', ':', '[', ']'];

    public function write(ReportTable $table, string $path): int
    {
        $writer = new Writer;
        $writer->openToFile($path);

        $sheet = $writer->getCurrentSheet();
        $sheet->setName(mb_substr(str_replace(self::SHEET_NAME_FORBIDDEN, ' ', $table->title), 0, self::SHEET_NAME_LENGTH));
        $sheet->setSheetView((new SheetView)->setFreezeRow(2));

        $header = $table->hasStatusColumn() ? ['Status', ...$table->columns] : $table->columns;
        $writer->addRow(Row::fromValues(array_map(CellValue::neutralise(...), $header), (new Style)->setFontBold()));

        $count = 0;

        foreach ($table->rows as $row) {
            $cells = array_map(CellValue::sheet(...), $row);
            $writer->addRow(Row::fromValues($table->hasStatusColumn() ? [$table->status(), ...$cells] : $cells));
            $count++;
        }

        if ($count === 0) {
            $writer->addRow(Row::fromValues([ReportTable::EMPTY_LINE]));
        }

        foreach ($table->noteRows() as $note) {
            $writer->addRow(Row::fromValues(array_map(CellValue::neutralise(...), $note)));
        }

        $writer->close();

        return $count;
    }
}
