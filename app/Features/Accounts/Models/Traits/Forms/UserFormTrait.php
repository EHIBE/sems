<?php

declare(strict_types=1);

namespace App\Features\Accounts\Models\Traits\Forms;

use App\Features\Directory\Contracts\DepartmentList;
use App\Shared\Authorization\Role;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

trait UserFormTrait
{
    /**
     * @return array<int, Section>
     */
    public static function getForm(): array
    {
        return [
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
        ];
    }

    /**
     * @return array<int, Section>
     */
    public static function getVolunteerForm(): array
    {
        return [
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
