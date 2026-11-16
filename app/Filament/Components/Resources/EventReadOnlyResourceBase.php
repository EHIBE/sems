<?php

declare(strict_types=1);

namespace App\Filament\Components\Resources;

use App\Features\Events\Models\Event;
use App\Filament\Components\Infolists\EventDetailInfolist;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Components\Queries\EditionScope;
use App\Filament\Components\Tables\EventReadOnlyTable;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * @extends resource<Event>
 */
abstract class EventReadOnlyResourceBase extends Resource
{
    protected static ?string $model = Event::class;

    protected static ?string $slug = 'events';

    protected static ?string $modelLabel = 'event';

    protected static ?string $navigationLabel = 'Events';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Events;

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'name';

    /**
     * @return Builder<Event>
     */
    public static function getEloquentQuery(): Builder
    {
        return EditionScope::apply(parent::getEloquentQuery());
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return EventDetailInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EventReadOnlyTable::configure($table);
    }
}
