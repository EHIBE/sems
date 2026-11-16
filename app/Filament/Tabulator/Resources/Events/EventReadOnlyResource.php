<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Resources\Events;

use App\Filament\Components\Resources\EventReadOnlyResourceBase;
use App\Filament\Tabulator\Resources\Events\Pages\ListEvents;
use App\Filament\Tabulator\Resources\Events\Pages\ViewEvent;
use App\Filament\Tabulator\Resources\Events\RelationManagers\VolunteerAssignmentsRelationManager;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\RelationManagers\RelationGroup;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Resources\RelationManagers\RelationManagerConfiguration;

final class EventReadOnlyResource extends EventReadOnlyResourceBase
{
    /**
     * @return array<class-string<RelationManager>|RelationGroup|RelationManagerConfiguration>
     */
    public static function getRelations(): array
    {
        return [
            VolunteerAssignmentsRelationManager::class,
        ];
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListEvents::route('/'),
            'view' => ViewEvent::route('/{record}'),
        ];
    }
}
