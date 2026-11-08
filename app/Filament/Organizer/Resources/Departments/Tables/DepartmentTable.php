<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Departments\Tables;

use App\Features\Directory\Models\Department;
use App\Filament\Organizer\Resources\Departments\DepartmentResource;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

final class DepartmentTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns(Department::getTableSchema())
            ->defaultSort('code')
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->emptyStateIcon(Heroicon::OutlinedBuildingOffice2)
            ->emptyStateHeading('No departments yet')
            ->emptyStateDescription('Add the departments that compete in the intramurals. Every result and ranking refers to them.')
            ->emptyStateActions([
                Action::make('create')
                    ->label('New department')
                    ->icon(Heroicon::OutlinedPlus)
                    ->url(fn (): string => DepartmentResource::getUrl('create'))
                    ->visible(fn (): bool => DepartmentResource::canCreate()),
            ])
            ->recordActions([
                EditAction::make(),
                DepartmentResource::makeDeleteAction(),
            ]);
    }
}
