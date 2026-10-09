<?php

declare(strict_types=1);

namespace App\Features\Accounts\Filament\Ssg\Resources\VolunteerResource\Pages;

use App\Features\Accounts\Filament\Ssg\Resources\VolunteerResource;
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
