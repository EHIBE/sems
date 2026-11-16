<?php

declare(strict_types=1);

namespace App\Filament\Publication\Resources\ResultFeed\Tables;

use App\Features\Submissions\Models\ResultVersion;
use App\Filament\Publication\Resources\ResultFeed\Pages\ListResultFeed;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class ResultFeedTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns(ResultVersion::getFeedTableSchema())
            ->filters(ResultVersion::getFeedFilters())
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('updated_at')->orderByDesc('id'))
            ->paginationMode(PaginationMode::Cursor)
            ->defaultPaginationPageOption(ListResultFeed::DEFAULT_PER_PAGE)
            ->paginationPageOptions([ListResultFeed::DEFAULT_PER_PAGE, 50, ListResultFeed::MAX_PER_PAGE])
            ->emptyStateHeading('Nothing has been submitted yet')
            ->emptyStateDescription('Results appear here as soon as volunteers submit them, newest first. Unverified results are marked.')
            ->emptyStateIcon(Heroicon::OutlinedSignal)
            ->poll('30s')
            ->striped();
    }
}
