<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Resources\DeductionReports;

use App\Filament\Components\Actions\DeductionReportActions;
use App\Filament\Components\Actions\RowActionGroup;
use App\Filament\Components\Resources\DeductionReportResourceBase;
use App\Filament\Components\Tables\DeductionReportTable;
use App\Filament\Tabulator\Resources\DeductionReports\Pages\ListDeductionReports;
use App\Filament\Tabulator\Resources\DeductionReports\Pages\ViewDeductionReport;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\PageRegistration;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

final class DeductionReportResource extends DeductionReportResourceBase
{
    public static function table(Table $table): Table
    {
        return DeductionReportTable::configure($table, [
            RowActionGroup::make([
                ViewAction::make()->label('Review'),
                DeductionReportActions::approve(),
                DeductionReportActions::reopen(),
                DeductionReportActions::reject(),
            ]),
        ], 'SSG files a report when it catches a team breaking an event guideline. Approve or reject each one here, before or during the final deliberation.');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListDeductionReports::route('/'),
            'view' => ViewDeductionReport::route('/{record}'),
        ];
    }
}
