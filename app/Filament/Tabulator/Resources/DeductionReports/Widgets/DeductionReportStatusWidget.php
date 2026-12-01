<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Resources\DeductionReports\Widgets;

use App\Features\Standings\Enums\DeductionReportStatus;
use App\Filament\Components\Widgets\DeductionReportStatusWidgetBase;
use App\Filament\Tabulator\Resources\DeductionReports\DeductionReportResource;

final class DeductionReportStatusWidget extends DeductionReportStatusWidgetBase
{
    public static function canView(): bool
    {
        return DeductionReportResource::canViewAny();
    }

    protected function statuses(): array
    {
        return [DeductionReportStatus::Pending, DeductionReportStatus::Approved, DeductionReportStatus::Rejected];
    }

    protected function pendingDetail(): string
    {
        return 'Review these. The deliberation cannot be finalized while one is pending';
    }
}
