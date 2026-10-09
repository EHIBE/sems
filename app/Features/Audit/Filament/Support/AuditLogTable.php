<?php

declare(strict_types=1);

namespace App\Features\Audit\Filament\Support;

use App\Features\Audit\Models\AuditLogEntry;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;

final class AuditLogTable
{
    public const int DEFAULT_PER_PAGE = 25;

    public const int MAX_PER_PAGE = 100;

    private const int REASON_PREVIEW_LENGTH = 60;

    public static function configure(Table $table): Table
    {
        $timezone = config()->string('uss.display_timezone');

        return $table
            ->columns([
                TextColumn::make('occurred_at')
                    ->label('Occurred at ('.$timezone.')')
                    ->dateTime('Y-m-d H:i:s', $timezone)
                    ->sortable(),
                TextColumn::make('actor_type')
                    ->label('Actor')
                    ->formatStateUsing(fn (AuditLogEntry $record): string => AuditLogLabels::actor($record))
                    ->sortable(),
                TextColumn::make('action')
                    ->formatStateUsing(fn (AuditLogEntry $record): string => $record->action->value)
                    ->sortable(),
                TextColumn::make('subject_type')
                    ->label('Subject')
                    ->formatStateUsing(fn (AuditLogEntry $record): ?string => AuditLogLabels::subject($record))
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('edition_id')
                    ->label('Edition')
                    ->formatStateUsing(fn (AuditLogEntry $record): ?string => AuditLogLabels::edition($record))
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('reason')
                    ->limit(self::REASON_PREVIEW_LENGTH)
                    ->tooltip(fn (AuditLogEntry $record): ?string => self::reasonTooltip($record))
                    ->placeholder('-'),
                TextColumn::make('ip')
                    ->label('IP address')
                    ->placeholder('-'),
            ])
            ->filters(AuditLogFilters::all(), layout: FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(3)
            ->defaultSort('occurred_at', 'desc')
            ->defaultPaginationPageOption(self::DEFAULT_PER_PAGE)
            ->paginationPageOptions([self::DEFAULT_PER_PAGE, 50, self::MAX_PER_PAGE])
            ->recordActions([ViewAction::make()])
            ->emptyStateHeading('No audit entries match')
            ->striped();
    }

    private static function reasonTooltip(AuditLogEntry $entry): ?string
    {
        if ($entry->reason === null || mb_strlen($entry->reason) <= self::REASON_PREVIEW_LENGTH) {
            return null;
        }

        return $entry->reason;
    }
}
