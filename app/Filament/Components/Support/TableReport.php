<?php

declare(strict_types=1);

namespace App\Filament\Components\Support;

use App\Features\Reporting\DTOs\ExportReportData;
use App\Features\Reporting\DTOs\ReportDateRange;
use App\Features\Reporting\Enums\ReportFormat;
use App\Features\Reporting\Enums\ReportKind;
use BackedEnum;
use Carbon\CarbonImmutable;
use Closure;
use DateTimeInterface;
use Filament\Support\Contracts\HasLabel;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\BaseFilter;
use Filament\Tables\Filters\Indicator;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;
use Stringable;

final class TableReport
{
    private const int CHUNK_SIZE = 500;

    private const string LIST_SEPARATOR = ', ';

    /**
     * @param  (Closure(Builder<Model>, ?ReportDateRange): void)|null  $scope
     */
    public static function data(
        HasTable $livewire,
        ReportKind $kind,
        ReportFormat $format,
        bool $isProjected = false,
        ?ReportDateRange $dateRange = null,
        ?Closure $scope = null,
        ?int $sourceEditionId = null,
    ): ExportReportData {
        $columns = array_values($livewire->getTable()->getVisibleColumns());

        [$rows, $count] = $livewire->getTable()->hasQuery()
            ? self::queryRows($livewire, $columns, $dateRange, $scope)
            : self::recordRows($livewire, $columns);

        return new ExportReportData(
            kind: $kind,
            format: $format,
            columns: array_map(static fn (Column $column): string => self::plain($column->getLabel()), $columns),
            rows: $rows,
            rowCount: $count,
            filters: self::filters($livewire),
            isProjected: $isProjected,
            dateRange: $dateRange,
            sourceEditionId: $sourceEditionId,
        );
    }

    /**
     * @param  list<Column>  $columns
     * @param  (Closure(Builder<Model>, ?ReportDateRange): void)|null  $scope
     * @return array{0: LazyCollection<int, list<int|float|string|null>>, 1: int}
     */
    private static function queryRows(HasTable $livewire, array $columns, ?ReportDateRange $dateRange, ?Closure $scope): array
    {
        $query = $livewire->getTableQueryForExport();

        if ($scope instanceof Closure) {
            $scope($query, $dateRange);
        }

        $rows = $query->lazy(self::CHUNK_SIZE)->map(static fn (Model $record): array => self::row($columns, $record));

        return [$rows, (clone $query)->count()];
    }

    /**
     * @param  list<Column>  $columns
     * @return array{0: LazyCollection<int, list<int|float|string|null>>, 1: int}
     */
    private static function recordRows(HasTable $livewire, array $columns): array
    {
        $source = $livewire->getTableRecords();
        $records = [];

        foreach ($source instanceof Collection ? $source->all() : $source->items() as $record) {
            $records[] = self::record($record);
        }

        return [LazyCollection::make($records)->map(static fn (Model|array $record): array => self::row($columns, $record)), count($records)];
    }

    /**
     * @return Model|array<string, mixed>
     */
    private static function record(mixed $record): Model|array
    {
        if ($record instanceof Model) {
            return $record;
        }

        $fields = [];

        foreach (is_array($record) ? $record : [] as $key => $value) {
            $fields[(string) $key] = $value;
        }

        return $fields;
    }

    /**
     * @param  list<Column>  $columns
     * @param  Model|array<string, mixed>  $record
     * @return list<int|float|string|null>
     */
    private static function row(array $columns, Model|array $record): array
    {
        return array_map(static fn (Column $column): int|float|string|null => self::cell($column->record($record)), $columns);
    }

    private static function cell(Column $column): int|float|string|null
    {
        $value = self::value($column, $column->getState());

        if (! $column instanceof TextColumn) {
            return $value;
        }

        $description = self::plain($column->getDescriptionBelow() ?? $column->getDescriptionAbove());

        if ($description === '') {
            return $value;
        }

        return $value === null || $value === '' ? $description : $value."\n".$description;
    }

    private static function value(Column $column, mixed $state): int|float|string|null
    {
        if (is_array($state)) {
            return implode(self::LIST_SEPARATOR, array_map(static fn (mixed $item): string => (string) self::value($column, $item), $state));
        }

        $formatted = $state !== null && $column instanceof TextColumn ? $column->formatState($state) : $state;

        return match (true) {
            $formatted === null, $formatted === '' => self::placeholder($column),
            is_bool($formatted) => $formatted ? 'Yes' : 'No',
            is_int($formatted), is_float($formatted) => $formatted,
            $formatted instanceof HasLabel => self::plain($formatted->getLabel()),
            $formatted instanceof BackedEnum => (string) $formatted->value,
            $formatted instanceof DateTimeInterface => DisplayTimezone::format(CarbonImmutable::instance($formatted)),
            default => self::plain($formatted),
        };
    }

    private static function placeholder(Column $column): ?string
    {
        $placeholder = self::plain($column->getPlaceholder());

        return $placeholder === '' ? null : $placeholder;
    }

    /**
     * @return list<string>
     */
    private static function filters(HasTable $livewire): array
    {
        $labels = [];

        foreach ($livewire->getTable()->getFilters() as $filter) {
            $labels = [...$labels, ...self::indicators($filter)];
        }

        $search = method_exists($livewire, 'getTableSearch') ? $livewire->getTableSearch() : null;
        $search = is_string($search) ? trim($search) : '';

        return $search === '' ? $labels : [...$labels, 'Search: '.$search];
    }

    /**
     * @return list<string>
     */
    private static function indicators(BaseFilter $filter): array
    {
        return array_values(array_map(static fn (Indicator $indicator): string => self::plain($indicator->getLabel()), $filter->getIndicators()));
    }

    private static function plain(mixed $value): string
    {
        $text = match (true) {
            $value instanceof Htmlable => $value->toHtml(),
            is_scalar($value), $value instanceof Stringable => (string) $value,
            default => '',
        };

        return trim(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
}
