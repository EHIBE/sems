<?php

declare(strict_types=1);

namespace App\Features\Reporting\DTOs;

use App\Features\Reporting\Enums\ReportFormat;
use App\Features\Reporting\Enums\ReportKind;
use App\Features\Reporting\Exceptions\InvalidExportException;

final readonly class ExportReportData
{
    /**
     * @param  list<string>  $columns
     * @param  iterable<int, list<int|float|string|null>>  $rows
     * @param  list<string>  $filters
     * @param  list<string>  $notes
     * @param  list<array{name: string, affiliation: string|null}>  $signatures  The judges who sign the printed sheet
     * @param  list<ReportSection>  $sections  Further tables printed before the main one, only on the PDF
     */
    public function __construct(
        public ReportKind $kind,
        public ReportFormat $format,
        public array $columns,
        public iterable $rows,
        public int $rowCount,
        public array $filters = [],
        public bool $isProjected = false,
        public ?ReportDateRange $dateRange = null,
        public ?string $subject = null,
        public array $notes = [],
        public ?int $sourceEditionId = null,
        public array $signatures = [],
        public array $sections = [],
    ) {
        if ($columns === []) {
            throw InvalidExportException::noColumns();
        }

        if ($kind->needsDateRange() && ! $dateRange instanceof ReportDateRange) {
            throw InvalidExportException::dateRangeRequired();
        }
    }
}
