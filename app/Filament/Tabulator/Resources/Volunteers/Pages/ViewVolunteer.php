<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Resources\Volunteers\Pages;

use App\Features\Accounts\Models\User;
use App\Filament\Tabulator\Resources\Volunteers\VolunteerResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

/**
 * @extends ViewRecord<User>
 */
final class ViewVolunteer extends ViewRecord
{
    protected static string $resource = VolunteerResource::class;

    /**
     * @return array<int, EditAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
