<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Awards\Tables;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Standings\Models\Award;
use App\Filament\Components\Actions\RowActionGroup;
use App\Filament\Organizer\Resources\Awards\AwardResource;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class AwardTable
{
    public static function configure(Table $table): Table
    {
        $eventNames = array_column(array_map(static fn (EventData $event): array => [$event->id, $event->name], resolve(EventCatalog::class)->forCurrentEdition()), 1, 0);

        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('activeWinner:id,award_id,winner_names'))
            ->columns(Award::getTableSchema($eventNames))
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy('event_id')->orderBy('title'))
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->emptyStateIcon(Heroicon::OutlinedTrophy)
            ->emptyStateHeading('No awards yet')
            ->emptyStateDescription('Create an award for an event, such as Best Debater, with the bonus points it adds. COA assigns its winner in the final deliberation.')
            ->recordAction(null)
            ->recordActions([
                RowActionGroup::make([
                    EditAction::make()->hidden(fn (Award $record): bool => AwardResource::isLocked($record)),
                    AwardResource::makeDeleteAction(),
                ]),
            ]);
    }
}
