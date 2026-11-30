<?php

declare(strict_types=1);

namespace App\Filament\Publication\Resources\Events\Pages;

use App\Features\Events\Models\Event;
use App\Filament\Components\Actions\BracketLinkAction;
use App\Filament\Publication\Resources\Events\EventReadOnlyResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

/**
 * @extends ViewRecord<Event>
 */
final class ViewEvent extends ViewRecord
{
    protected static string $resource = EventReadOnlyResource::class;

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [BracketLinkAction::make()];
    }
}
