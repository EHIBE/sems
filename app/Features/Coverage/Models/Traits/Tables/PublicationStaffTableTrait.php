<?php

declare(strict_types=1);

namespace App\Features\Coverage\Models\Traits\Tables;

use App\Features\Coverage\Enums\StaffRole;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;

trait PublicationStaffTableTrait
{
    /**
     * @return array<int, TextColumn|IconColumn>
     */
    public static function getTableSchema(): array
    {
        return [
            TextColumn::make('name')
                ->label('Name')
                ->icon(Heroicon::OutlinedUser)
                ->searchable()
                ->sortable(),
            TextColumn::make('role')
                ->label('Role')
                ->badge()
                ->color('gray')
                ->sortable(),
            IconColumn::make('is_active')
                ->label('Active')
                ->boolean()
                ->sortable(),
            TextColumn::make('updated_at')
                ->label('Updated')
                ->dateTime('d M Y, h:i A', 'Asia/Manila')
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
        ];
    }

    /**
     * @return array<int, SelectFilter|TernaryFilter>
     */
    public static function getFilters(): array
    {
        return [
            SelectFilter::make('role')
                ->label('Role')
                ->options(StaffRole::class),
            TernaryFilter::make('is_active')
                ->label('Active')
                ->trueLabel('Active only')
                ->falseLabel('Inactive only')
                ->default(true),
        ];
    }
}
