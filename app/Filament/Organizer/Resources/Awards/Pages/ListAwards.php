<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Awards\Pages;

use App\Filament\Organizer\Resources\Awards\AwardResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListAwards extends ListRecords
{
    protected static string $resource = AwardResource::class;

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New award'),
        ];
    }
}
