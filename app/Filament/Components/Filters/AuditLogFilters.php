<?php

declare(strict_types=1);

namespace App\Filament\Components\Filters;

use App\Features\Audit\Models\AuditLogEntry;
use App\Filament\Components\Labels\AuditLogLabels;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorKind;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Filters\BaseFilter;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

final class AuditLogFilters
{
    private const string NO_EDITION = 'none';

    /**
     * @return array<int, BaseFilter>
     */
    public static function all(): array
    {
        return [
            self::dateRange(),
            self::action(),
            self::actorKind(),
            self::subjectType(),
            self::edition(),
            self::subjectId(),
        ];
    }

    private static function dateRange(): Filter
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

    private static function action(): SelectFilter
    {
        return SelectFilter::make('action')
            ->label('Action')
            ->placeholder('All actions')
            ->options(self::actionOptions())
            ->searchable();
    }

    private static function actorKind(): SelectFilter
    {
        return SelectFilter::make('actor_type')
            ->label('Actor kind')
            ->placeholder('All actor kinds')
            ->options(self::enumOptions(ActorKind::cases()));
    }

    private static function subjectType(): SelectFilter
    {
        return SelectFilter::make('subject_type')
            ->label('Subject type')
            ->placeholder('All subject types')
            ->options(self::enumOptions(AuditSubject::cases()));
    }

    private static function edition(): SelectFilter
    {
        return SelectFilter::make('edition')
            ->label('Edition')
            ->placeholder('All editions')
            ->options(self::editionOptions(...))
            ->query(self::applyEdition(...));
    }

    private static function subjectId(): Filter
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
