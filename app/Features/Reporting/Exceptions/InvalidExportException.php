<?php

declare(strict_types=1);

namespace App\Features\Reporting\Exceptions;

use App\Features\Reporting\Enums\ReportKind;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class InvalidExportException extends ProblemException
{
    public static function tooManyRows(ReportKind $kind, int $rows): self
    {
        return new self('The export has '.$rows.' rows. The limit is '.$kind->rowCap().'. Narrow the filters and try again.');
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
        return new self('Choose CSV, Excel or PDF.');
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
