<?php

declare(strict_types=1);

namespace App\Features\Audit\Models\Traits\Tables;

use App\Features\Audit\Models\AuditLogEntry;
use App\Features\Audit\Policies\AuditLogEntryPolicy;
use App\Filament\Components\Labels\AuditLogLabels;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorKind;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\BaseFilter;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

trait AuditLogEntryTableTrait
{
    private const int REASON_PREVIEW_LENGTH = 60;

    private const string NO_EDITION = 'none';

    /**
     * @return array<int, TextColumn>
     */
    public static function getTableSchema(bool $isScoped = false): array
    {
        $timezone = config()->string('sems.display_timezone');

        return [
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
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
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
                ->sortable()
                ->visibleFrom('md'),
            TextColumn::make('edition_id')
                ->label('Edition')
                ->icon(Heroicon::OutlinedFlag)
                ->formatStateUsing(static fn (AuditLogEntry $record): ?string => AuditLogLabels::edition($record))
                ->placeholder('-')
                ->toggleable()
                ->sortable()
                ->visibleFrom('md'),
            TextColumn::make('reason')
                ->limit(self::REASON_PREVIEW_LENGTH)
                ->tooltip(static fn (AuditLogEntry $record): ?string => self::reasonTooltip($record))
                ->placeholder('-')
                ->wrap()
                ->toggleable()
                ->visibleFrom('md'),
            ...($isScoped ? [] : [TextColumn::make('ip')
                ->label('IP address')
                ->icon(Heroicon::OutlinedGlobeAlt)
                ->placeholder('-')
                ->toggleable()
                ->visibleFrom('md')]),
        ];
    }

    /**
     * @return array<int, BaseFilter>
     */
    public static function getFilters(bool $isScoped = false): array
    {
        return [
            self::dateRangeFilter(),
            self::actionFilter(),
            self::actorKindFilter(),
            self::subjectTypeFilter($isScoped ? AuditLogEntryPolicy::SCOPED_SUBJECTS : AuditSubject::cases()),
            ...($isScoped ? [] : [self::editionFilter()]),
            self::subjectIdFilter(),
        ];
    }

    private static function reasonTooltip(AuditLogEntry $entry): ?string
    {
        if ($entry->reason === null || mb_strlen($entry->reason) <= self::REASON_PREVIEW_LENGTH) {
            return null;
        }

        return $entry->reason;
    }

    private static function dateRangeFilter(): Filter
    {
        return Filter::make('occurred_at')
            ->label('Date range')
            ->schema([
                DatePicker::make('from')->label('From'),
                DatePicker::make('until')->label('Until'),
            ])
            ->columns(2)
            ->query(self::applyDateRange(...))
            ->indicateUsing(self::dateRangeIndicators(...));
    }

    private static function actionFilter(): SelectFilter
    {
        return SelectFilter::make('action')
            ->label('Action')
            ->placeholder('All actions')
            ->options(self::actionOptions())
            ->searchable();
    }

    private static function actorKindFilter(): SelectFilter
    {
        return SelectFilter::make('actor_type')
            ->label('Actor kind')
            ->placeholder('All actor kinds')
            ->options(self::enumOptions(ActorKind::cases()));
    }

    /**
     * @param  array<int, AuditSubject>  $subjects
     */
    private static function subjectTypeFilter(array $subjects): SelectFilter
    {
        return SelectFilter::make('subject_type')
            ->label('Subject type')
            ->placeholder('All subject types')
            ->options(self::enumOptions($subjects));
    }

    private static function editionFilter(): SelectFilter
    {
        return SelectFilter::make('edition')
            ->label('Edition')
            ->placeholder('All editions')
            ->options(self::editionOptions(...))
            ->query(self::applyEdition(...));
    }

    private static function subjectIdFilter(): Filter
    {
        return Filter::make('subject_id')
            ->label('Subject id')
            ->schema([
                TextInput::make('subject_id')->label('Subject id')->placeholder('For example 41')->prefixIcon(Heroicon::OutlinedHashtag)->numeric()->integer()->minValue(1),
            ])
            ->query(self::applySubjectId(...))
            ->indicateUsing(self::subjectIdIndicators(...));
    }

    /**
     * @param  Builder<AuditLogEntry>  $query
     * @param  array<string, mixed>  $data
     */
    private static function applyDateRange(Builder $query, array $data): void
    {
        $displayTimezone = config()->string('sems.display_timezone');
        $storageTimezone = config()->string('app.timezone');
        $from = self::localDay($data['from'] ?? null, $displayTimezone);
        $until = self::localDay($data['until'] ?? null, $displayTimezone);

        if ($from instanceof CarbonImmutable) {
            $query->where('occurred_at', '>=', $from->startOfDay()->setTimezone($storageTimezone));
        }

        if ($until instanceof CarbonImmutable) {
            $query->where('occurred_at', '<=', $until->endOfDay()->setTimezone($storageTimezone));
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    private static function dateRangeIndicators(array $data): array
    {
        $displayTimezone = config()->string('sems.display_timezone');
        $indicators = [];

        foreach (['from' => 'From', 'until' => 'Until'] as $field => $label) {
            $day = self::localDay($data[$field] ?? null, $displayTimezone);

            if ($day instanceof CarbonImmutable) {
                $indicators[$field] = $label.' '.$day->toDateString();
            }
        }

        return $indicators;
    }

    /**
     * @param  Builder<AuditLogEntry>  $query
     * @param  array<string, mixed>  $data
     */
    private static function applyEdition(Builder $query, array $data): void
    {
        $value = $data['value'] ?? null;

        if ($value === self::NO_EDITION) {
            $query->whereNull('edition_id');

            return;
        }

        $editionId = self::positiveInt($value);

        if ($editionId !== null) {
            $query->where('edition_id', $editionId);
        }
    }

    /**
     * @param  Builder<AuditLogEntry>  $query
     * @param  array<string, mixed>  $data
     */
    private static function applySubjectId(Builder $query, array $data): void
    {
        $subjectId = self::positiveInt($data['subject_id'] ?? null);

        if ($subjectId !== null) {
            $query->where('subject_id', $subjectId);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, string>
     */
    private static function subjectIdIndicators(array $data): array
    {
        $subjectId = self::positiveInt($data['subject_id'] ?? null);

        if ($subjectId === null) {
            return [];
        }

        return ['subject_id' => 'Subject id '.$subjectId];
    }

    /**
     * @return array<int|string, string>
     */
    private static function editionOptions(): array
    {
        $options = [self::NO_EDITION => 'No edition'];
        $editionIds = AuditLogEntry::query()
            ->whereNotNull('edition_id')
            ->distinct()
            ->orderBy('edition_id')
            ->pluck('edition_id');

        foreach ($editionIds as $editionId) {
            if (is_numeric($editionId)) {
                $options[(int) $editionId] = 'Edition #'.(int) $editionId;
            }
        }

        return $options;
    }

    /**
     * @return array<string, array<string, string>>
     */
    private static function actionOptions(): array
    {
        $groups = [];

        foreach (AuditAction::cases() as $action) {
            $group = Str::headline(Str::before($action->value, '.'));
            $groups[$group][$action->value] = AuditLogLabels::action($action);
        }

        return $groups;
    }

    /**
     * @param  array<int, BackedEnum>  $cases
     * @return array<string, string>
     */
    private static function enumOptions(array $cases): array
    {
        $options = [];

        foreach ($cases as $case) {
            $value = (string) $case->value;
            $options[$value] = Str::headline($value);
        }

        return $options;
    }

    private static function localDay(mixed $value, string $timezone): ?CarbonImmutable
    {
        if (! is_string($value) || preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $parts) !== 1) {
            return null;
        }

        if (! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            return null;
        }

        return CarbonImmutable::parse($value, $timezone);
    }

    private static function positiveInt(mixed $value): ?int
    {
        $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $number === false ? null : $number;
    }
}
