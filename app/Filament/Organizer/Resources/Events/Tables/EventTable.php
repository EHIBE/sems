<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Events\Tables;

use App\Features\Events\Models\Event;
use App\Filament\Components\Actions\BracketLinkAction;
use App\Filament\Components\Actions\RowActionGroup;
use App\Filament\Organizer\Resources\Events\EventResource;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class EventTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns(Event::getTableSchema())
            ->filters(Event::getFilters())
            ->modifyQueryUsing(fn (Builder $query): Builder => BracketLinkAction::scope($query)->withCount('sessions'))
            ->defaultSort('name')
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->emptyStateHeading('No events yet')
            ->emptyStateDescription('Events of the current edition appear here. Create the first one to start scheduling and scoring.')
            ->emptyStateIcon(Heroicon::OutlinedTrophy)
            ->emptyStateActions([
                Action::make('createEvent')
                    ->label('New event')
                    ->icon(Heroicon::OutlinedPlus)
                    ->url(fn (): string => EventResource::getUrl('create'))
                    ->visible(fn (): bool => EventResource::canCreate()),
            ])
            ->recordActions([
                RowActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    BracketLinkAction::make(),
                    EventResource::makeDeleteAction(),
                ]),
            ]);
    }
}
