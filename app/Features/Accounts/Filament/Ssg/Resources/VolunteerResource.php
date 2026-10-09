<?php

declare(strict_types=1);

namespace App\Features\Accounts\Filament\Ssg\Resources;

use App\Features\Accounts\Filament\Actions\DeactivateAccountTableAction;
use App\Features\Accounts\Filament\Actions\ReactivateAccountTableAction;
use App\Features\Accounts\Filament\Actions\ResetPasswordTableAction;
use App\Features\Accounts\Filament\Ssg\Resources\VolunteerResource\Pages\CreateVolunteer;
use App\Features\Accounts\Filament\Ssg\Resources\VolunteerResource\Pages\EditVolunteer;
use App\Features\Accounts\Filament\Ssg\Resources\VolunteerResource\Pages\ListVolunteers;
use App\Features\Accounts\Models\User;
use App\Features\Directory\Contracts\DepartmentList;
use App\Shared\Authorization\Role;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends resource<User>
 */
final class VolunteerResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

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
        return $schema->components([
            TextInput::make('name')
                ->required()
                ->maxLength(255),
            TextInput::make('username')
                ->required()
                ->minLength(3)
                ->maxLength(64),
            Select::make('department_id')
                ->label('Department')
                ->options(fn (DepartmentList $departments): array => self::departmentOptions($departments))
                ->searchable()
                ->native(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        $departments = self::departmentOptions(app(DepartmentList::class));

        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('username')->searchable()->sortable(),
                TextColumn::make('department_id')
                    ->label('Department')
                    ->formatStateUsing(fn (?int $state): string => $state === null ? '' : ($departments[$state] ?? '')),
                IconColumn::make('active')->boolean(),
            ])
            ->filters([
                TernaryFilter::make('active'),
            ])
            ->defaultSort('name')
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->recordActions([
                EditAction::make(),
                DeactivateAccountTableAction::make(),
                ReactivateAccountTableAction::make(),
                ResetPasswordTableAction::make(),
            ]);
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListVolunteers::route('/'),
            'create' => CreateVolunteer::route('/create'),
            'edit' => EditVolunteer::route('/{record}/edit'),
        ];
    }

    /**
     * @return array<int, string>
     */
    private static function departmentOptions(DepartmentList $departments): array
    {
        $options = [];

        foreach ($departments->all() as $department) {
            $options[$department->id] = $department->code.' - '.$department->name;
        }

        return $options;
    }
}
