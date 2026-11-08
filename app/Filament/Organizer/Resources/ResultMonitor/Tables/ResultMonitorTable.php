<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\ResultMonitor\Tables;

use App\Features\Submissions\Models\ResultVersion;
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
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('updated_at')->orderByDesc('id'))
            ->defaultPaginationPageOption(ListResultMonitor::DEFAULT_PER_PAGE)
            ->paginationPageOptions([ListResultMonitor::DEFAULT_PER_PAGE, 50, ListResultMonitor::MAX_PER_PAGE])
            ->emptyStateHeading('No results have been submitted yet')
            ->emptyStateDescription('Results entered by volunteers for the current edition appear here, with the latest version of each.')
            ->emptyStateIcon(Heroicon::OutlinedClipboardDocumentList)
            ->striped();
    }
}
