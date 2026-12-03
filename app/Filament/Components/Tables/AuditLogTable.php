<?php

declare(strict_types=1);

namespace App\Filament\Components\Tables;

use App\Features\Audit\Models\AuditLogEntry;
use Filament\Actions\ViewAction;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;

final class AuditLogTable
{
    public const int DEFAULT_PER_PAGE = 25;

    public const int MAX_PER_PAGE = 100;

    public static function configure(Table $table, bool $isScoped = false): Table
    {
        return $table
            ->columns(AuditLogEntry::getTableSchema($isScoped))
            ->filters(AuditLogEntry::getFilters($isScoped), layout: FiltersLayout::AboveContentCollapsible)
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
                ->description(isset($filters['edition']) ? 'Narrow the log to an actor kind, a subject, an edition or one record.' : 'Narrow the log to an actor kind, a subject or one record.')
                ->columns(2)
                ->columnSpanFull()
                ->schema(array_values(array_filter([$filters['actor_type'], $filters['subject_type'], $filters['edition'] ?? null, $filters['subject_id']]))),
        ];
    }
}
