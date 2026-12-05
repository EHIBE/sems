<?php

declare(strict_types=1);

namespace App\Features\Reporting\Exceptions;

use App\Features\Reporting\Enums\ReportFormat;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class InvalidExportException extends ProblemException
{
    public static function tooManyRows(ReportFormat $format, int $cap, int $rows): self
    {
        $advice = $format === ReportFormat::Pdf ? 'Narrow the filters or choose CSV or Excel.' : 'Narrow the filters and try again.';

        return new self('The export has '.$rows.' rows. The limit is '.$cap.'. '.$advice);
    }

    public static function dateRangeRequired(): self
    {
        return new self('Choose a date range for this export.');
    }

    public static function dateRangeInvalid(): self
    {
        return new self('Choose a valid date range: the start date must be on or before the end date.');
    }

    public static function dateRangeTooWide(int $maximumDays): self
    {
        return new self('The date range is too wide. Choose at most '.$maximumDays.' days.');
    }

    public static function unknownFormat(): self
    {
        return new self('Choose CSV, Excel, PDF or JSON.');
    }

    public static function noColumns(): self
    {
        return new self('There are no columns to export.');
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
