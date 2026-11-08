<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Departments;

use App\Features\Directory\Actions\DeleteDepartmentAction;
use App\Features\Directory\Models\Department;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Notification\ProblemNotification;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Organizer\Resources\Departments\Pages\CreateDepartment;
use App\Filament\Organizer\Resources\Departments\Pages\EditDepartment;
use App\Filament\Organizer\Resources\Departments\Pages\ListDepartments;
use App\Filament\Organizer\Resources\Departments\Schemas\DepartmentForm;
use App\Filament\Organizer\Resources\Departments\Tables\DepartmentTable;
use App\Shared\Core\Problems\ProblemException;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

final class DepartmentResource extends Resource
{
    protected static ?string $model = Department::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Directory;

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return DepartmentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DepartmentTable::configure($table);
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListDepartments::route('/'),
            'create' => CreateDepartment::route('/create'),
            'edit' => EditDepartment::route('/{record}/edit'),
        ];
    }

    public static function makeDeleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->using(function (Department $record, DeleteDepartmentAction $deleteDepartment): bool {
                try {
                    $deleteDepartment->execute(PanelActor::current(), $record->id);
                } catch (ProblemException $problemException) {
                    ProblemNotification::make($problemException)->send();

                    return false;
                }

                return true;
            });
    }
}
