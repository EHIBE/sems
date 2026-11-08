<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Volunteers\Pages;

use App\Filament\Organizer\Resources\Volunteers\VolunteerResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListVolunteers extends ListRecords
{
    protected static string $resource = VolunteerResource::class;

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
