<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Events;

use App\Features\Events\Actions\DeleteEventAction;
use App\Features\Events\Models\Event;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Infolists\EventDetailInfolist;
use App\Filament\Components\Notification\EventActionFeedback;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Components\Queries\EditionScope;
use App\Filament\Organizer\Resources\Events\Pages\CreateEvent;
use App\Filament\Organizer\Resources\Events\Pages\EditEvent;
use App\Filament\Organizer\Resources\Events\Pages\ListEvents;
use App\Filament\Organizer\Resources\Events\Pages\ViewEvent;
use App\Filament\Organizer\Resources\Events\Pages\ViewEventBracket;
use App\Filament\Organizer\Resources\Events\RelationManagers\EntriesRelationManager;
use App\Filament\Organizer\Resources\Events\RelationManagers\PointsTableRelationManager;
use App\Filament\Organizer\Resources\Events\RelationManagers\RoundsRelationManager;
use App\Filament\Organizer\Resources\Events\RelationManagers\SegmentsRelationManager;
use App\Filament\Organizer\Resources\Events\RelationManagers\SessionsRelationManager;
use App\Filament\Organizer\Resources\Events\Schemas\EventForm;
use App\Filament\Organizer\Resources\Events\Tables\EventTable;
use App\Shared\Core\Problems\ProblemException;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\RelationManagers\RelationGroup;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Resources\RelationManagers\RelationManagerConfiguration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * @extends resource<Event>
 */
final class EventResource extends Resource
{
    protected static ?string $model = Event::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Events;

    protected static ?string $navigationLabel = 'Events';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'name';

    /**
     * @return Builder<Event>
     */
    public static function getEloquentQuery(): Builder
    {
        return EditionScope::apply(parent::getEloquentQuery());
    }

    public static function form(Schema $schema): Schema
    {
        return EventForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return EventDetailInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EventTable::configure($table);
    }

    /**
     * @return array<class-string<RelationManager>|RelationGroup|RelationManagerConfiguration>
     */
    public static function getRelations(): array
    {
        return [
            SegmentsRelationManager::class,
            SessionsRelationManager::class,
            EntriesRelationManager::class,
            PointsTableRelationManager::class,
            RoundsRelationManager::class,
        ];
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListEvents::route('/'),
            'create' => CreateEvent::route('/create'),
            'view' => ViewEvent::route('/{record}'),
            'edit' => EditEvent::route('/{record}/edit'),
            'bracket' => ViewEventBracket::route('/{record}/bracket'),
        ];
    }

    public static function makeDeleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->using(function (Event $record, DeleteEventAction $deleteEvent): bool {
                try {
                    $deleteEvent->execute(PanelActor::current(), $record->id);
                } catch (ProblemException $problemException) {
                    EventActionFeedback::halt($problemException);
                }

                return true;
            });
    }
}
