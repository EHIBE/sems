<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Venues\Tables;

use App\Features\Directory\Models\Venue;
use App\Filament\Components\Actions\RowActionGroup;
use App\Filament\Organizer\Resources\Venues\VenueResource;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

final class VenueTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns(Venue::getTableSchema())
            ->defaultSort('name')
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->emptyStateIcon(Heroicon::OutlinedMapPin)
            ->emptyStateHeading('No venues yet')
            ->emptyStateDescription('Add the places where events are held so events can be scheduled at them.')
            ->emptyStateActions([
                Action::make('create')
                    ->label('New venue')
                    ->icon(Heroicon::OutlinedPlus)
                    ->url(fn (): string => VenueResource::getUrl('create'))
                    ->visible(fn (): bool => VenueResource::canCreate()),
            ])
            ->recordActions([
                RowActionGroup::make([
                    EditAction::make(),
                    VenueResource::makeDeleteAction(),
                ]),
            ]);
    }
}
