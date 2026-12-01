<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\DeductionReports\Widgets;

use App\Features\Standings\Enums\DeductionReportStatus;
use App\Filament\Components\Widgets\DeductionReportStatusWidgetBase;
use App\Filament\Organizer\Resources\DeductionReports\DeductionReportResource;
use App\Shared\Settings\BrandingLabel;

final class DeductionReportStatusWidget extends DeductionReportStatusWidgetBase
{
    public static function canView(): bool
    {
        return DeductionReportResource::canViewAny();
    }

    protected function statuses(): array
    {
        return DeductionReportStatus::cases();
    }

    protected function pendingDetail(): string
    {
        return 'Waiting for '.BrandingLabel::tabulator().'. You can still edit or withdraw your own';
    }
}
