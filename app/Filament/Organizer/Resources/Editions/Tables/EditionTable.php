<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Editions\Tables;

use App\Features\Editions\Models\Edition;
use App\Filament\Components\Actions\RowActionGroup;
use App\Filament\Organizer\Resources\Editions\EditionResource;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

final class EditionTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns(Edition::getTableSchema())
            ->filters(Edition::getFilters())
            ->defaultSort('starts_on', 'desc')
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->emptyStateIcon(Heroicon::OutlinedCalendarDays)
            ->emptyStateHeading('No editions yet')
            ->emptyStateDescription('Create the edition for this year, or a rehearsal edition to train with fake data.')
            ->emptyStateActions([
                Action::make('create')
                    ->label('New edition')
                    ->icon(Heroicon::OutlinedPlus)
                    ->url(fn (): string => EditionResource::getUrl('create'))
                    ->visible(fn (): bool => EditionResource::canCreate()),
            ])
            ->recordActions([
                RowActionGroup::make([
                    EditAction::make(),
                    EditionResource::makeActivateAction(),
                    EditionResource::makeCloseAction(),
                ]),
            ]);
    }
}
