<?php

declare(strict_types=1);

namespace App\Features\Verification\Filament\Coa\Widgets;

use App\Features\Verification\DTOs\DecisionDayData;
use App\Features\Verification\Filament\Support\DisplayTimezone;
use App\Features\Verification\Filament\Support\PanelAccess;
use App\Features\Verification\Filament\Support\ViewedEdition;
use App\Features\Verification\Models\Queries\DecisionTrend;
use App\Shared\Filament\EditionLabel;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\View\View;

final class DecisionsOverTimeChart extends ChartWidget
{
    private const int DAYS = 14;

    protected static ?int $sort = 40;

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '260px';

    protected ?string $emptyStateHeading = 'No approvals or rejections yet';

    protected ?string $emptyStateDescription = 'The chart fills in as COA approves and rejects results.';

    protected string|BackedEnum|null $emptyStateIcon = Heroicon::OutlinedChartBar;

    public static function canView(): bool
    {
        return PanelAccess::allows('review');
    }

    public function getHeading(): string
    {
        return EditionLabel::heading('Approvals and rejections', ViewedEdition::isRehearsal());
    }

    public function getDescription(): string
    {
        return 'Decisions per day over the last '.self::DAYS.' days ('.DisplayTimezone::name().').';
    }

    public function getEmptyState(): View
    {
        return view('filament.widgets.compact-empty-state', [
            'icon' => $this->getEmptyStateIcon(),
            'heading' => $this->getEmptyStateHeading(),
            'description' => $this->getEmptyStateDescription(),
        ]);
    }

    public function getChartAssistiveContent(): string
    {
        $days = $this->days();

        return 'Approvals: '.array_sum(array_map(static fn (DecisionDayData $day): int => $day->approvals, $days))
            .'. Rejections: '.array_sum(array_map(static fn (DecisionDayData $day): int => $day->rejections, $days)).'.';
    }

    protected function getType(): string
    {
        return 'bar';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $days = $this->days();

        if (array_sum(array_map(static fn (DecisionDayData $day): int => $day->approvals + $day->rejections, $days)) === 0) {
            return [];
        }

        return [
            'datasets' => [
                [
                    'label' => 'Approved',
                    'data' => array_map(static fn (DecisionDayData $day): int => $day->approvals, $days),
                    'backgroundColor' => '#16a34a',
                    'borderColor' => '#16a34a',
                ],
                [
                    'label' => 'Rejected',
                    'data' => array_map(static fn (DecisionDayData $day): int => $day->rejections, $days),
                    'backgroundColor' => '#dc2626',
                    'borderColor' => '#dc2626',
                ],
            ],
            'labels' => array_map(static fn (DecisionDayData $day): string => $day->label, $days),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'scales' => [
                'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]],
            ],
            'plugins' => [
                'legend' => ['display' => true],
            ],
        ];
    }

    /**
     * @return list<DecisionDayData>
     */
    private function days(): array
    {
        if (! self::canView()) {
            return [];
        }

        return resolve(DecisionTrend::class)->days(self::DAYS, DisplayTimezone::name());
    }
}
