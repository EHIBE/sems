<?php

declare(strict_types=1);

namespace App\Filament\Components\Tables;

use App\Features\Events\Models\Event;
use App\Filament\Components\Actions\BracketLinkAction;
use App\Filament\Components\Actions\RowActionGroup;
use App\Shared\Settings\BrandingLabel;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class EventReadOnlyTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns(Event::getReadOnlyTableSchema())
            ->filters(Event::getReadOnlyFilters())
            ->modifyQueryUsing(fn (Builder $query): Builder => BracketLinkAction::scope($query))
            ->defaultSort('name')
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->emptyStateHeading('No events yet')
            ->emptyStateDescription('Events of the current edition appear here once the '.BrandingLabel::organizer().' has created them.')
            ->emptyStateIcon(Heroicon::OutlinedTrophy)
            ->recordActions([
                RowActionGroup::make([
                    ViewAction::make(),
                    BracketLinkAction::make(),
                ]),
            ]);
    }
}
