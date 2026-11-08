<?php

declare(strict_types=1);

namespace App\Filament\Components\Tables;

use App\Features\Audit\Models\AuditLogEntry;
use App\Filament\Components\Filters\AuditLogFilters;
use App\Filament\Components\Labels\AuditLogLabels;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorKind;
use Filament\Actions\ViewAction;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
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
        $timezone = config()->string('sems.display_timezone');

        return $table
            ->columns([
                TextColumn::make('occurred_at')
                    ->label('Occurred at ('.$timezone.')')
                    ->dateTime('Y-m-d H:i:s', $timezone)
                    ->icon(Heroicon::OutlinedClock)
                    ->tooltip('Stored in UTC, shown in '.$timezone.' time')
                    ->sortable(),
                TextColumn::make('action')
                    ->label('Action')
                    ->badge()
                    ->formatStateUsing(static fn (AuditAction $state): string => AuditLogLabels::action($state))
                    ->color(static fn (AuditAction $state): string => AuditLogLabels::actionColor($state))
                    ->icon(static fn (AuditAction $state): Heroicon => AuditLogLabels::actionIcon($state))
                    ->description(static fn (AuditLogEntry $record): string => $record->action->value)
                    ->sortable(),
                TextColumn::make('actor_type')
                    ->label('Actor kind')
                    ->badge()
                    ->formatStateUsing(static fn (ActorKind $state): string => AuditLogLabels::actorKind($state))
                    ->color(static fn (ActorKind $state): string => AuditLogLabels::actorKindColor($state))
                    ->icon(static fn (ActorKind $state): Heroicon => AuditLogLabels::actorKindIcon($state))
                    ->sortable(),
                TextColumn::make('actor')
                    ->label('Actor')
                    ->weight(FontWeight::Bold)
                    ->state(static fn (AuditLogEntry $record): string => AuditLogLabels::actor($record))
                    ->sortable(['actor_type', 'actor_id']),
                TextColumn::make('subject_type')
                    ->label('Subject')
                    ->formatStateUsing(static fn (AuditLogEntry $record): ?string => AuditLogLabels::subject($record))
                    ->description(static fn (AuditLogEntry $record): ?string => $record->subject_type instanceof AuditSubject ? AuditLogLabels::subjectType($record->subject_type) : null)
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('edition_id')
                    ->label('Edition')
                    ->icon(Heroicon::OutlinedFlag)
                    ->formatStateUsing(static fn (AuditLogEntry $record): ?string => AuditLogLabels::edition($record))
                    ->placeholder('-')
                    ->toggleable()
                    ->sortable(),
                TextColumn::make('reason')
                    ->limit(self::REASON_PREVIEW_LENGTH)
                    ->tooltip(static fn (AuditLogEntry $record): ?string => self::reasonTooltip($record))
                    ->placeholder('-')
                    ->wrap()
                    ->toggleable(),
                TextColumn::make('ip')
                    ->label('IP address')
                    ->icon(Heroicon::OutlinedGlobeAlt)
                    ->placeholder('-')
                    ->toggleable(),
            ])
            ->filters(AuditLogFilters::all(), layout: FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns(2)
            ->filtersFormSchema(self::filterSections(...))
            ->defaultSort('occurred_at', 'desc')
            ->defaultPaginationPageOption(self::DEFAULT_PER_PAGE)
            ->paginationPageOptions([self::DEFAULT_PER_PAGE, 50, self::MAX_PER_PAGE])
            ->recordActions([ViewAction::make()->label('Details')->icon(Heroicon::OutlinedEye)])
            ->emptyStateIcon(Heroicon::OutlinedClipboardDocumentList)
            ->emptyStateHeading('No audit entries match')
            ->emptyStateDescription('Every state change and every denied privileged attempt is recorded here, newest first.')
            ->striped();
    }

    /**
     * @param  array<string, Group>  $filters
     * @return array<int, Section>
     */
    private static function filterSections(array $filters): array
    {
        return [
            Section::make('When and what')
                ->icon(Heroicon::OutlinedCalendarDays)
                ->description('Narrow the log to a day range and the kind of change.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([$filters['occurred_at'], $filters['action']]),
            Section::make('Who and where')
                ->icon(Heroicon::OutlinedUserGroup)
                ->description('Narrow the log to an actor kind, a subject, an edition or one record.')
                ->columns(2)
                ->columnSpanFull()
                ->schema([$filters['actor_type'], $filters['subject_type'], $filters['edition'], $filters['subject_id']]),
        ];
    }

    private static function reasonTooltip(AuditLogEntry $entry): ?string
    {
        if ($entry->reason === null || mb_strlen($entry->reason) <= self::REASON_PREVIEW_LENGTH) {
            return null;
        }

        return $entry->reason;
    }
}
