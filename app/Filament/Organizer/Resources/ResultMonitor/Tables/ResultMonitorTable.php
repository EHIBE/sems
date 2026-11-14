<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\ResultMonitor\Tables;

use App\Features\Reporting\DTOs\ExportReportData;
use App\Features\Reporting\Enums\ReportFormat;
use App\Features\Reporting\Enums\ReportKind;
use App\Features\Submissions\Models\ResultVersion;
use App\Filament\Components\Actions\ExportTableAction;
use App\Filament\Components\Support\ResultSheetReport;
use App\Filament\Organizer\Resources\ResultMonitor\Pages\ListResultMonitor;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class ResultMonitorTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns(ResultVersion::getMonitorTableSchema())
            ->filters(ResultVersion::getMonitorFilters())
            ->recordActions([
                ExportTableAction::make('exportSheet')
                    ->report(ReportKind::ResultSheet)
                    ->label('Result sheet')
                    ->source(fn (ResultVersion $record, ReportFormat $format): ExportReportData => ResultSheetReport::data($record->id, $format)),
            ])
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('updated_at')->orderByDesc('id'))
            ->defaultPaginationPageOption(ListResultMonitor::DEFAULT_PER_PAGE)
            ->paginationPageOptions([ListResultMonitor::DEFAULT_PER_PAGE, 50, ListResultMonitor::MAX_PER_PAGE])
            ->emptyStateHeading('No results have been submitted yet')
            ->emptyStateDescription('Results entered by volunteers for the current edition appear here, with the latest version of each.')
            ->emptyStateIcon(Heroicon::OutlinedClipboardDocumentList)
            ->striped();
    }
}
