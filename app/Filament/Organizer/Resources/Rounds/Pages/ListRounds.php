<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Rounds\Pages;

use App\Filament\Organizer\Resources\Rounds\RoundResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListRounds extends ListRecords
{
    protected static string $resource = RoundResource::class;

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
