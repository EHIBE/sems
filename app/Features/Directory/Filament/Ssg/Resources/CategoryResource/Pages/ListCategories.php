<?php

declare(strict_types=1);

namespace App\Features\Directory\Filament\Ssg\Resources\CategoryResource\Pages;

use App\Features\Directory\Filament\Ssg\Resources\CategoryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListCategories extends ListRecords
{
    protected static string $resource = CategoryResource::class;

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
