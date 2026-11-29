<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Resources\Volunteers;

use App\Features\Accounts\Models\User;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Tabulator\Resources\Volunteers\Pages\CreateVolunteer;
use App\Filament\Tabulator\Resources\Volunteers\Pages\EditVolunteer;
use App\Filament\Tabulator\Resources\Volunteers\Pages\ListVolunteers;
use App\Filament\Tabulator\Resources\Volunteers\Pages\ViewVolunteer;
use App\Filament\Tabulator\Resources\Volunteers\RelationManagers\AssignedRoundsRelationManager;
use App\Filament\Tabulator\Resources\Volunteers\Schemas\VolunteerForm;
use App\Filament\Tabulator\Resources\Volunteers\Tables\VolunteerTable;
use App\Shared\Authorization\Role;
use BackedEnum;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * @extends resource<User>
 */
final class VolunteerResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Accounts;

    protected static ?int $navigationSort = 20;

    protected static ?string $navigationLabel = 'Volunteer accounts';

    protected static ?string $modelLabel = 'volunteer';

    protected static ?string $pluralModelLabel = 'volunteers';

    protected static ?string $slug = 'volunteers';

    protected static ?string $recordTitleAttribute = 'name';

    /**
     * @return Builder<User>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('role', Role::Volunteer);
    }

    public static function getViewAnyAuthorizationResponse(): Response
    {
        return self::getAuthorizationResponse('viewAnyVolunteer');
    }

    public static function getCreateAuthorizationResponse(): Response
    {
        return self::getAuthorizationResponse('createVolunteer');
    }

    public static function form(Schema $schema): Schema
    {
        return VolunteerForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return VolunteerTable::configure($table);
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListVolunteers::route('/'),
            'create' => CreateVolunteer::route('/create'),
            'view' => ViewVolunteer::route('/{record}'),
            'edit' => EditVolunteer::route('/{record}/edit'),
        ];
    }

    /**
     * @return array<class-string<RelationManager>>
     */
    public static function getRelations(): array
    {
        return [
            AssignedRoundsRelationManager::class,
        ];
    }
}
