<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Resources\DeductionReports\Pages;

use App\Features\Standings\Models\DeductionReport;
use App\Filament\Components\Actions\DeductionReportActions;
use App\Filament\Tabulator\Resources\DeductionReports\DeductionReportResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

/**
 * @extends ViewRecord<DeductionReport>
 */
final class ViewDeductionReport extends ViewRecord
{
    protected static string $resource = DeductionReportResource::class;

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            DeductionReportActions::approve(),
            DeductionReportActions::reject(),
            DeductionReportActions::reopen(),
        ];
    }
}
