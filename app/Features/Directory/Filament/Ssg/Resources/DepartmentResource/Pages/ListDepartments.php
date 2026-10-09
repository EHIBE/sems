<?php

declare(strict_types=1);

namespace App\Features\Directory\Filament\Ssg\Resources\DepartmentResource\Pages;

use App\Features\Directory\Filament\Ssg\Resources\DepartmentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListDepartments extends ListRecords
{
    protected static string $resource = DepartmentResource::class;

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
