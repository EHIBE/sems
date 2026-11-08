<?php

declare(strict_types=1);

namespace App\Filament\Publication\Resources\Events;

use App\Filament\Components\Resources\EventReadOnlyResourceBase;
use App\Filament\Publication\Resources\Events\Pages\ListEvents;
use App\Filament\Publication\Resources\Events\Pages\ViewEvent;
use Filament\Resources\Pages\PageRegistration;

final class EventReadOnlyResource extends EventReadOnlyResourceBase
{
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
