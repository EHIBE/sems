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
use Filament\Tables\Filters\TernaryFilter;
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
        return $schema->components([
            Section::make('Identity')
                ->description('The name shown to the SSG and the sign-in name the volunteer uses on the volunteer app.')
                ->icon(Heroicon::OutlinedIdentification)
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label('Full name')
                        ->placeholder('Juan Dela Cruz')
                        ->prefixIcon(Heroicon::OutlinedUser)
                        ->required()
                        ->maxLength(255)
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    TextInput::make('username')
                        ->label('Username')
                        ->placeholder('juan.delacruz')
                        ->prefixIcon(Heroicon::OutlinedAtSymbol)
                        ->helperText('At least 3 characters, used to sign in.')
                        ->required()
                        ->minLength(3)
                        ->maxLength(64)
                        ->columnSpan(['default' => 2, 'md' => 1]),
                ]),
            Section::make('Assignment')
                ->description('The department this volunteer belongs to. Leave it empty for a volunteer who serves every department.')
                ->icon(Heroicon::OutlinedBuildingOffice2)
                ->columns(2)
                ->schema([
                    Select::make('department_id')
                        ->label('Department')
                        ->options(fn (DepartmentList $departments): array => self::departmentOptions($departments))
                        ->placeholder('No department')
                        ->prefixIcon(Heroicon::OutlinedBuildingOffice2)
                        ->searchable()
                        ->native(false)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $departments = self::departmentOptions(app(DepartmentList::class));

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
                TextColumn::make('department_id')
                    ->label('Department')
                    ->badge()
                    ->icon(Heroicon::OutlinedBuildingOffice2)
                    ->placeholder('No department')
                    ->formatStateUsing(fn (?int $state): string => $state === null ? '' : ($departments[$state] ?? '')),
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
                TernaryFilter::make('active'),
            ])
            ->defaultSort('name')
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->emptyStateIcon(Heroicon::OutlinedUserGroup)
            ->emptyStateHeading('No volunteer accounts yet')
            ->emptyStateDescription('Create a volunteer account so a department volunteer can sign in to the volunteer app and enter results.')
            ->emptyStateActions([
                Action::make('create')
                    ->label('New volunteer')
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
