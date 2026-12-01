<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Teams\Tables;

use App\Features\Directory\Models\Team;
use App\Filament\Components\Actions\RowActionGroup;
use App\Filament\Organizer\Resources\Teams\TeamResource;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

final class TeamTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns(Team::getTableSchema())
            ->defaultSort('code')
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->emptyStateIcon(Heroicon::OutlinedBuildingOffice2)
            ->emptyStateHeading('No teams yet')
            ->emptyStateDescription('Add the teams that compete in the intramurals. Every result and ranking refers to them.')
            ->emptyStateActions([
                Action::make('create')
                    ->label('New team')
                    ->icon(Heroicon::OutlinedPlus)
                    ->url(fn (): string => TeamResource::getUrl('create'))
                    ->visible(fn (): bool => TeamResource::canCreate()),
            ])
            ->recordActions([
                RowActionGroup::make([
                    EditAction::make(),
                    TeamResource::makeDeleteAction(),
                ]),
            ]);
    }
}
