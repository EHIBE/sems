<?php

declare(strict_types=1);

namespace App\Features\Events\Filament\Ssg\Resources\EventResource\Pages;

use App\Features\Events\Filament\Ssg\Resources\EventResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListEvents extends ListRecords
{
    protected static string $resource = EventResource::class;

    /**
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
