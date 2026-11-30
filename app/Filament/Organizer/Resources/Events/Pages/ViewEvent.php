<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Events\Pages;

use App\Features\Events\Models\Event;
use App\Filament\Components\Actions\BracketLinkAction;
use App\Filament\Organizer\Resources\Events\EventResource;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

/**
 * @extends ViewRecord<Event>
 */
final class ViewEvent extends ViewRecord
{
    protected static string $resource = EventResource::class;

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            BracketLinkAction::make(),
        ];
    }
}
