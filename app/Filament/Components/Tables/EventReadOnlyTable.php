<?php

declare(strict_types=1);

namespace App\Filament\Components\Tables;

use App\Features\Events\Models\Event;
use App\Shared\Settings\BrandingLabel;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

final class EventReadOnlyTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns(Event::getReadOnlyTableSchema())
            ->filters(Event::getReadOnlyFilters())
            ->defaultSort('name')
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->emptyStateHeading('No events yet')
            ->emptyStateDescription('Events of the current edition appear here once the '.BrandingLabel::organizer().' has created them.')
            ->emptyStateIcon(Heroicon::OutlinedTrophy)
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
