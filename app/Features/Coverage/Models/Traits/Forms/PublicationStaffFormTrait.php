<?php

declare(strict_types=1);

namespace App\Features\Coverage\Models\Traits\Forms;

use App\Features\Coverage\Enums\StaffRole;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

trait PublicationStaffFormTrait
{
    /**
     * @return array<int, TextInput|Select>
     */
    public static function getForm(): array
    {
        return [
            TextInput::make('name')
                ->label('Name')
                ->prefixIcon(Heroicon::OutlinedUser)
                ->required()
                ->trim()
                ->minLength(2)
                ->maxLength(80),
            Select::make('role')
                ->label('Role')
                ->options(StaffRole::class)
                ->native(false)
                ->required(),
        ];
    }
}
