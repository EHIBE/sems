<?php

declare(strict_types=1);

namespace App\Features\Events\Filament\Tvp\Resources;

use App\Features\Events\Filament\Support\EventReadOnlyResourceBase;
use App\Features\Events\Filament\Tvp\Resources\EventReadOnlyResource\Pages\ListEvents;
use App\Features\Events\Filament\Tvp\Resources\EventReadOnlyResource\Pages\ViewEvent;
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
