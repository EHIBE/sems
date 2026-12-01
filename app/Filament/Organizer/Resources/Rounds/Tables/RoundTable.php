<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Rounds\Tables;

use App\Features\Scoring\Models\Round;
use App\Filament\Components\Actions\RowActionGroup;
use App\Filament\Organizer\Resources\Rounds\RoundResource;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class RoundTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns(Round::getTableSchema())
            ->filters(Round::getFilters())
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy('event_id')->orderBy('sequence'))
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->emptyStateHeading('No rounds yet')
            ->emptyStateDescription('Rounds split an event into heats or stages, each with its own result. Add one to an event of the current edition.')
            ->emptyStateIcon(Heroicon::OutlinedQueueList)
            ->emptyStateActions([
                Action::make('createRound')
                    ->label('New round')
                    ->icon(Heroicon::OutlinedPlus)
                    ->url(fn (): string => RoundResource::getUrl('create'))
                    ->visible(fn (): bool => RoundResource::canCreate()),
            ])
            ->recordActions([
                RowActionGroup::make([
                    Round::getViewAction(),
                    EditAction::make(),
                    RoundResource::makeDeleteAction(),
                ]),
            ]);
    }
}
