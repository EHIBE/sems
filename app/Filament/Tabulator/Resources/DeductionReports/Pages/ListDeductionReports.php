<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Resources\DeductionReports\Pages;

use App\Features\Standings\Enums\DeductionReportStatus;
use App\Filament\Tabulator\Resources\DeductionReports\DeductionReportResource;
use App\Filament\Tabulator\Resources\DeductionReports\Widgets\DeductionReportStatusWidget;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Builder;

final class ListDeductionReports extends ListRecords
{
    protected static string $resource = DeductionReportResource::class;

    public function getSubheading(): string
    {
        return 'Approve a report before the final deliberation and it is deducted when the deliberation starts. Approve it during the deliberation and it is deducted at once. COA cannot finalize while a report is pending.';
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'pending' => Tab::make('Pending review')
                ->icon(Heroicon::OutlinedClock)
                ->badge(fn (): int => DeductionReportResource::getEloquentQuery()->where('status', DeductionReportStatus::Pending)->count())
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', DeductionReportStatus::Pending)),
            'approved' => Tab::make('Approved')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', DeductionReportStatus::Approved)),
            'all' => Tab::make('All'),
        ];
    }

    /**
     * @return array<class-string<Widget>>
     */
    protected function getHeaderWidgets(): array
    {
        return [DeductionReportStatusWidget::class];
    }
}
