<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Resources\Volunteers\Pages;

use App\Filament\Tabulator\Resources\Volunteers\VolunteerResource;
use App\Filament\Tabulator\Resources\Volunteers\Widgets\VolunteerDutyWidget;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Widgets\Widget;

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

    /**
     * @return array<class-string<Widget>>
     */
    protected function getHeaderWidgets(): array
    {
        return [VolunteerDutyWidget::class];
    }
}
