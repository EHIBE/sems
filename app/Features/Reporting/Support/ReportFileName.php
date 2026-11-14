<?php

declare(strict_types=1);

namespace App\Features\Reporting\Support;

use App\Features\Reporting\Enums\ReportFormat;
use App\Features\Reporting\Enums\ReportKind;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

final class ReportFileName
{
    private const string NO_EDITION = 'all';

    public static function for(ReportKind $kind, ReportFormat $format, string $editionName, CarbonImmutable $generatedAt): string
    {
        $edition = Str::slug(Str::ascii($editionName));

        return 'sems-'.($edition === '' ? self::NO_EDITION : $edition).'-'.$kind->value.'-'.$generatedAt->format('Ymd-Hi').'.'.$format->value;
    }
}
