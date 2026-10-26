<?php

declare(strict_types=1);

namespace App\Features\Submissions\Filament\Jpg\Widgets;

use App\Features\Submissions\Filament\Support\ResultListingContext;
use App\Features\Submissions\Filament\Support\ResultsWidgetAccess;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Support\DisplayTime;
use App\Shared\Filament\EditionLabel;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\View\View;

final class SubmissionsOverTimeChart extends ChartWidget
{
    private const int DAYS = 14;

    protected static ?int $sort = 30;

    protected ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '280px';

    protected string $color = 'primary';

    protected ?string $emptyStateHeading = 'No results submitted in the last 14 days';

    protected ?string $emptyStateDescription = 'Volunteer submissions of the current edition show up here day by day.';

    private ?bool $rehearsal = null;

    public static function canView(): bool
    {
        return ResultsWidgetAccess::allows();
    }

    public function getHeading(): string
    {
        return EditionLabel::heading('Results submitted per day', $this->isRehearsal());
    }

    public function getDescription(): string
    {
        return 'Result versions submitted by volunteers over the last '.self::DAYS.' days.';
    }

    public function getEmptyState(): View
    {
        return view('filament.widgets.compact-empty-state', [
            'icon' => $this->getEmptyStateIcon(),
            'heading' => $this->getEmptyStateHeading(),
            'description' => $this->getEmptyStateDescription(),
        ]);
    }

    public function getEmptyStateIcon(): Heroicon
    {
        return Heroicon::OutlinedChartBar;
    }

    protected function getType(): string
    {
        return 'line';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['display' => false]],
            'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        if (! self::canView()) {
            return [];
        }

        $timezone = DisplayTime::timezone();
        $today = resolve(Clock::class)->now()->setTimezone($timezone)->startOfDay();
        $from = $today->subDays(self::DAYS - 1);
        $counts = $this->countsByDay($from, $today->endOfDay(), $timezone);

        if (array_sum($counts) === 0) {
            return [];
        }

        $labels = [];
        $series = [];

        for ($day = $from; $day <= $today; $day = $day->addDay()) {
            $key = $day->format('Y-m-d');
            $labels[] = $day->format('D j M');
            $series[] = $counts[$key] ?? 0;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Results submitted',
                    'data' => $series,
                    'tension' => 0.3,
                    'fill' => false,
                ],
            ],
            'labels' => $labels,
        ];
    }

    /**
     * @return array<string, int>
     */
    private function countsByDay(CarbonImmutable $from, CarbonImmutable $to, string $timezone): array
    {
        $context = resolve(ResultListingContext::class);
        $this->rehearsal = $context->editionIsRehearsal();
        $eventIds = $context->eventIds();

        if ($eventIds === []) {
            return [];
        }

        $submitted = ResultVersion::query()
            ->whereIn('event_id', $eventIds)
            ->whereBetween('submitted_at', [$from->utc(), $to->utc()])
            ->pluck('submitted_at');

        $counts = [];

        foreach ($submitted as $moment) {
            if (! $moment instanceof CarbonImmutable) {
                continue;
            }

            $key = $moment->setTimezone($timezone)->format('Y-m-d');
            $counts[$key] = ($counts[$key] ?? 0) + 1;
        }

        return $counts;
    }

    private function isRehearsal(): bool
    {
        $this->rehearsal ??= self::canView() && resolve(ResultListingContext::class)->editionIsRehearsal();

        return $this->rehearsal;
    }
}
