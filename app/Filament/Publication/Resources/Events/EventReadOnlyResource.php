<?php

declare(strict_types=1);

namespace App\Filament\Publication\Resources\Events;

use App\Filament\Components\RelationManagers\ReadOnlyRoundsRelationManager;
use App\Filament\Components\RelationManagers\ReadOnlySegmentsRelationManager;
use App\Filament\Components\Resources\EventReadOnlyResourceBase;
use App\Filament\Publication\Resources\Events\Pages\ListEvents;
use App\Filament\Publication\Resources\Events\Pages\ViewEvent;
use App\Filament\Publication\Resources\Events\Pages\ViewEventBracket;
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
        return [ReadOnlySegmentsRelationManager::class, ReadOnlyRoundsRelationManager::class];
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListEvents::route('/'),
            'view' => ViewEvent::route('/{record}'),
            'bracket' => ViewEventBracket::route('/{record}/bracket'),
        ];
    }
}
