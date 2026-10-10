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
use App\Shared\Filament\PanelNavigationGroup;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * @extends resource<User>
 */
final class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::Accounts;

    protected static ?int $navigationSort = 10;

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
            Section::make('Identity')
                ->description('Who this account belongs to. The username is the sign-in name and is fixed once the account exists.')
                ->icon(Heroicon::OutlinedIdentification)
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label('Full name')
                        ->placeholder('Maria Santos')
                        ->prefixIcon(Heroicon::OutlinedUser)
                        ->required()
                        ->maxLength(255)
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    TextInput::make('username')
                        ->label('Username')
                        ->placeholder('maria.santos')
                        ->prefixIcon(Heroicon::OutlinedAtSymbol)
                        ->helperText(fn (string $operation): string => $operation === 'edit'
                            ? 'The username cannot be changed after the account is created.'
                            : 'At least 3 characters. It cannot be changed later.')
                        ->required()
                        ->minLength(3)
                        ->maxLength(64)
                        ->disabled(fn (string $operation): bool => $operation === 'edit')
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    TextInput::make('email')
                        ->label('Email address')
                        ->placeholder('name@example.com')
                        ->prefixIcon(Heroicon::OutlinedEnvelope)
                        ->helperText('Used for account notices. It is never shown on the public page.')
                        ->email()
                        ->required()
                        ->maxLength(255)
                        ->columnSpanFull(),
                ]),
            Section::make('Access')
                ->description('The role decides which panel the account opens and what it may do there.')
                ->icon(Heroicon::OutlinedShieldCheck)
                ->columns(2)
                ->schema([
                    Select::make('role')
                        ->label('Role')
                        ->options(self::roleOptions())
                        ->prefixIcon(Heroicon::OutlinedKey)
                        ->helperText('Only staff roles are listed. Volunteers are managed by the SSG.')
                        ->required()
                        ->native(false)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    ->description(fn (User $record): string => '@'.$record->username)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('username')
                    ->label('Username')
                    ->icon(Heroicon::OutlinedAtSymbol)
                    ->copyable()
                    ->copyMessage('Username copied')
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('email')
                    ->label('Email')
                    ->icon(Heroicon::OutlinedEnvelope)
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('role')
                    ->label('Role')
                    ->badge()
                    ->formatStateUsing(fn (Role $state): string => $state->label())
                    ->color(fn (Role $state): string => self::roleColor($state))
                    ->icon(fn (Role $state): Heroicon => self::roleIcon($state))
                    ->tooltip(fn (Role $state): string => 'Opens the '.strtoupper($state->panelId() ?? '').' panel'),
                IconColumn::make('active')
                    ->label('Active')
                    ->boolean()
                    ->trueIcon(Heroicon::OutlinedCheckCircle)
                    ->falseIcon(Heroicon::OutlinedNoSymbol)
                    ->tooltip(fn (User $record): string => $record->active ? 'Can sign in' : 'Deactivated, cannot sign in'),
                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('d M Y, h:i A', 'Asia/Manila')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('role')->options(self::roleOptions()),
                TernaryFilter::make('active'),
            ])
            ->defaultSort('name')
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->emptyStateIcon(Heroicon::OutlinedUsers)
            ->emptyStateHeading('No staff accounts yet')
            ->emptyStateDescription('Create the first staff account to give an SSG, COA or TVP member access to their panel.')
            ->emptyStateActions([
                Action::make('create')
                    ->label('New staff account')
                    ->icon(Heroicon::OutlinedPlus)
                    ->url(fn (): string => self::getUrl('create'))
                    ->visible(fn (): bool => self::canCreate()),
            ])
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

    public static function roleColor(Role $role): string
    {
        return match ($role) {
            Role::JpgAdmin => 'primary',
            Role::SsgOfficer => 'info',
            Role::CoaMember => 'warning',
            Role::TvpStaff => 'success',
            Role::Volunteer => 'gray',
        };
    }

    public static function roleIcon(Role $role): Heroicon
    {
        return match ($role) {
            Role::JpgAdmin => Heroicon::OutlinedCommandLine,
            Role::SsgOfficer => Heroicon::OutlinedUserGroup,
            Role::CoaMember => Heroicon::OutlinedClipboardDocumentCheck,
            Role::TvpStaff => Heroicon::OutlinedTv,
            Role::Volunteer => Heroicon::OutlinedHandRaised,
        };
    }
}
