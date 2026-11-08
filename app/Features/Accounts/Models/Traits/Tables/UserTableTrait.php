<?php

declare(strict_types=1);

namespace App\Features\Accounts\Models\Traits\Tables;

use App\Features\Accounts\Models\User;
use App\Features\Directory\Contracts\DepartmentList;
use App\Shared\Authorization\Role;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\BaseFilter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;

trait UserTableTrait
{
    /**
     * @return array<int, Column>
     */
    public static function getTableSchema(): array
    {
        return [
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
        ];
    }

    /**
     * @return array<int, BaseFilter>
     */
    public static function getFilters(): array
    {
        return [
            SelectFilter::make('role')->options(self::roleOptions()),
            TernaryFilter::make('active'),
        ];
    }

    /**
     * @return array<int, Column>
     */
    public static function getVolunteerTableSchema(): array
    {
        $departments = self::departmentOptions(app(DepartmentList::class));

        return [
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
        ];
    }

    /**
     * @return array<int, BaseFilter>
     */
    public static function getVolunteerFilters(): array
    {
        return [
            TernaryFilter::make('active'),
        ];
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
