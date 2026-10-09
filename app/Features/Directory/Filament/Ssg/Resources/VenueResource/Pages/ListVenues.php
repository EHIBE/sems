<?php

declare(strict_types=1);

namespace App\Features\Directory\Filament\Ssg\Resources\VenueResource\Pages;

use App\Features\Directory\Filament\Ssg\Resources\VenueResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListVenues extends ListRecords
{
    protected static string $resource = VenueResource::class;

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
