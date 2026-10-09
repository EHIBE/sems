<?php

declare(strict_types=1);

namespace App\Features\Accounts\Filament\Jpg\Resources;

use App\Features\Accounts\Filament\Actions\DeactivateAccountTableAction;
use App\Features\Accounts\Filament\Actions\ReactivateAccountTableAction;
use App\Features\Accounts\Filament\Actions\ResetPasswordTableAction;
use App\Features\Accounts\Filament\Jpg\Resources\UserResource\Pages\CreateUser;
use App\Features\Accounts\Filament\Jpg\Resources\UserResource\Pages\EditUser;
use App\Features\Accounts\Filament\Jpg\Resources\UserResource\Pages\ListUsers;
use App\Features\Accounts\Models\User;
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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends resource<User>
 */
final class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $navigationLabel = 'Users and roles';

    protected static ?string $modelLabel = 'staff user';

    protected static ?string $pluralModelLabel = 'staff users';

    protected static ?string $slug = 'staff-users';

    protected static ?string $recordTitleAttribute = 'name';

    /**
     * @return Builder<User>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('role', '!=', Role::Volunteer);
    }

    public static function getViewAnyAuthorizationResponse(): Response
    {
        return self::getAuthorizationResponse('viewAnyStaff');
    }

    public static function getCreateAuthorizationResponse(): Response
    {
        return self::getAuthorizationResponse('createStaff');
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
                ->maxLength(64)
                ->disabled(fn (string $operation): bool => $operation === 'edit'),
            TextInput::make('email')
                ->email()
                ->required()
                ->maxLength(255),
            Select::make('role')
                ->options(self::roleOptions())
                ->required()
                ->native(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('username')->searchable()->sortable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('role')
                    ->badge()
                    ->formatStateUsing(fn (Role $state): string => $state->label()),
                IconColumn::make('active')->boolean(),
            ])
            ->filters([
                SelectFilter::make('role')->options(self::roleOptions()),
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
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function roleOptions(): array
    {
        $options = [];

        foreach (Role::cases() as $role) {
            if ($role->isStaff()) {
                $options[$role->value] = $role->label();
            }
        }

        return $options;
    }
}
