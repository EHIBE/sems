<?php

declare(strict_types=1);

namespace App\Features\Reporting\Support;

use App\Features\Reporting\DTOs\ReportSection;
use App\Features\Reporting\DTOs\ReportTable;
use App\Features\Reporting\Enums\ReportOrientation;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Contracts\View\Factory as ViewFactory;
use RuntimeException;

final readonly class PdfReportWriter implements ReportWriter
{
    public const string VIEW = 'reports.table';

    private const string FONT = 'DejaVu Sans';

    private const string PAPER = 'a4';

    public const string PAGE_NUMBER_TEXT = 'Page {PAGE_NUM} of {PAGE_COUNT}';

    private const string PAGE_NUMBER_WIDEST = 'Page 000 of 000';

    private const float PAGE_NUMBER_SIZE = 7.0;

    private const float PAGE_SIDE_MARGIN = 39.7;

    private const float PAGE_NUMBER_BOTTOM = 29.0;

    private const array MUTED_INK = [0.294, 0.333, 0.388];

    private const int MINIMUM_WEIGHT = 4;

    private const int MAXIMUM_WEIGHT = 34;

    public function __construct(private ViewFactory $views) {}

    public function write(ReportTable $table, string $path): int
    {
        $rows = [];

        foreach ($table->rows as $row) {
            $rows[] = $row;
        }

        $dompdf = new Dompdf(new Options([
            'isRemoteEnabled' => false,
            'isPhpEnabled' => false,
            'isJavascriptEnabled' => false,
            'isHtml5ParserEnabled' => true,
            'defaultFont' => self::FONT,
            'defaultPaperSize' => self::PAPER,
        ]));
        $dompdf->setPaper($table->paper, $table->orientation === ReportOrientation::Landscape ? 'landscape' : 'portrait');
        $dompdf->loadHtml($this->html($table, $rows));
        $dompdf->render();
        $this->numberPages($dompdf);

        if (file_put_contents($path, $dompdf->output()) === false) {
            throw new RuntimeException('The export file could not be written.');
        }

        return count($rows);
    }

    /**
     * @param  list<list<int|float|string|null>>  $rows
     */
    public function html(ReportTable $table, array $rows): string
    {
        return $this->views->make(self::VIEW, [
            'table' => $table,
            'rows' => $rows,
            'widths' => $this->widths($table->columns, $rows),
            'alignments' => $this->alignments($table->columns, $rows),
            'sections' => array_map(fn (ReportSection $section): array => [
                'heading' => $section->heading,
                'columns' => $section->columns,
                'rows' => $section->rows,
                'widths' => $this->widths($section->columns, $section->rows),
                'alignments' => $this->alignments($section->columns, $section->rows),
            ], $table->sections),
        ])->render();
    }

    private function numberPages(Dompdf $dompdf): void
    {
        $canvas = $dompdf->getCanvas();
        $metrics = $dompdf->getFontMetrics();
        $font = $metrics->getFont(self::FONT);

        if ($font === null) {
            throw new RuntimeException('The report font is missing.');
        }

        $width = $metrics->getTextWidth(self::PAGE_NUMBER_WIDEST, $font, self::PAGE_NUMBER_SIZE);
        $x = $canvas->get_width() - self::PAGE_SIDE_MARGIN - $width;
        $y = $canvas->get_height() - self::PAGE_NUMBER_BOTTOM;

        $canvas->page_text($x, $y, self::PAGE_NUMBER_TEXT, $font, self::PAGE_NUMBER_SIZE, self::MUTED_INK);
    }

    /**
     * @param  list<string>  $columns
     * @param  list<list<int|float|string|null>>  $rows
     * @return list<float>
     */
    private function widths(array $columns, array $rows): array
    {
        $weights = [];

        foreach ($columns as $index => $label) {
            $longest = max(array_map($this->longestLine(...), [$label, ...array_column($rows, $index)]));
            $weights[] = min(max($longest, self::MINIMUM_WEIGHT), self::MAXIMUM_WEIGHT);
        }

        $total = array_sum($weights);

        return array_map(static fn (int $weight): float => round($weight * 100 / $total, 2), $weights);
    }

    /**
     * @param  list<string>  $columns
     * @param  list<list<int|float|string|null>>  $rows
     * @return list<string>
     */
    private function alignments(array $columns, array $rows): array
    {
        $alignments = [];

        foreach ($columns as $index => $label) {
            $alignments[] = $this->alignment($label, array_column($rows, $index));
        }

        return $alignments;
    }

    /**
     * @param  array<int, int|float|string|null>  $cells
     */
    private function alignment(string $label, array $cells): string
    {
        $filled = array_filter($cells, static fn (int|float|string|null $cell): bool => $cell !== null && $cell !== '');

        if ($filled === [] || array_filter($filled, static fn (int|float|string $cell): bool => ! CellValue::isNumber($cell)) !== []) {
            return 'text';
        }

        return mb_strtolower($label) === 'rank' ? 'rank' : 'number';
    }

    private function longestLine(int|float|string|null $value): int
    {
        $lines = explode("\n", (string) $value);

        return max(array_map(mb_strlen(...), $lines));
    }
}
