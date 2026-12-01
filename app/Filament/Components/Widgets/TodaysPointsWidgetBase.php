<?php

declare(strict_types=1);

namespace App\Filament\Components\Widgets;

use App\Features\Editions\DTOs\EditionData;
use App\Features\Standings\Contracts\DayPointsQuery;
use App\Features\Standings\DTOs\DayPointsData;
use App\Features\Standings\DTOs\DayPointsRowData;
use App\Features\Standings\Support\DayPointsText;
use App\Features\Standings\Support\PointsText;
use App\Filament\Components\Pages\DayPointsPageBase;
use App\Filament\Components\Queries\EditionScope;
use App\Filament\Components\Support\DisplayTimezone;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Widget;

/**
 * @phpstan-type ReadingRow array{label: string, value: string, detail: string, tone: ?string, icon: Heroicon, url: ?string, loud: bool, attributes: array<string, string>}
 */
abstract class TodaysPointsWidgetBase extends Widget
{
    protected ?string $pollingInterval = '30s';

    protected string $view = 'filament.widgets.reading-rows';

    protected int|string|array $columnSpan = 'full';

    /**
     * @return class-string<DayPointsPageBase>
     */
    abstract protected static function dayPointsPage(): string;

    public static function canView(): bool
    {
        return static::dayPointsPage()::canAccess();
    }

    /**
     * @return array{heading: string, description: string, pollingInterval: ?string, rows: list<ReadingRow>}
     */
    protected function getViewData(): array
    {
        $edition = EditionScope::current();
        $data = self::canView() && $edition instanceof EditionData ? resolve(DayPointsQuery::class)->forEdition($edition->id) : null;

        return [
            'heading' => "Today's points",
            'description' => $this->description($data),
            'pollingInterval' => $this->pollingInterval,
            'rows' => $this->rows($data),
        ];
    }

    private function description(?DayPointsData $data): string
    {
        if (! $data instanceof DayPointsData || $data->day === null) {
            return 'Official points per day appear once a scored event is scheduled.';
        }

        return $data->dayLabel().'. '.DayPointsText::statusLine($data, DisplayTimezone::name()).'.';
    }

    /**
     * @return list<ReadingRow>
     */
    private function rows(?DayPointsData $data): array
    {
        $url = static::dayPointsPage()::getUrl();

        if (! $data instanceof DayPointsData || $data->rows === []) {
            return [$this->row('No day points yet', '-', $data?->isPercentage === true ? 'This edition ranks teams by percentage' : 'Nothing official has been computed yet', Heroicon::OutlinedCalendarDays, $url)];
        }

        return array_map(fn (DayPointsRowData $row): array => $this->row(
            $row->rank.'. '.$row->teamCode.' '.$row->squadName,
            ($row->dayTenths > 0 ? '+' : '').PointsText::fromTenths($row->dayTenths),
            PointsText::fromTenths($row->runningTenths).' total',
            $row->rank === 1 ? Heroicon::OutlinedTrophy : Heroicon::OutlinedUserGroup,
            $url,
            $row->rank === 1 ? 'success' : null,
        ), $data->rows);
    }

    /**
     * @return ReadingRow
     */
    private function row(string $label, string $value, string $detail, Heroicon $icon, ?string $url, ?string $tone = null): array
    {
        return ['label' => $label, 'value' => $value, 'detail' => $detail, 'tone' => $tone, 'icon' => $icon, 'url' => $url, 'loud' => false, 'attributes' => []];
    }
}
