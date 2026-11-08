<?php

declare(strict_types=1);

namespace App\Filament\Coa\Resources\Events;

use App\Filament\Coa\Resources\Events\Pages\ListEvents;
use App\Filament\Coa\Resources\Events\Pages\ViewEvent;
use App\Filament\Components\Resources\EventReadOnlyResourceBase;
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
