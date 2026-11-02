<?php

declare(strict_types=1);

namespace App\Features\Standings\Filament\Ssg\Widgets;

use App\Features\Standings\DTOs\StandingRowData;
use App\Features\Standings\DTOs\StandingsData;
use App\Features\Standings\Filament\Support\CurrentStandings;
use App\Features\Standings\Filament\Support\StandingsLabels;
use App\Shared\Authorization\Role;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\View\View;

final class StandingsByDepartmentChart extends ChartWidget
{
    private const string FALLBACK_COLOR = '#0B5D33';

    protected static ?int $sort = 30;

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = '30s';

    protected int|string|array $columnSpan = ['default' => 1, 'md' => 2, 'xl' => 3, '2xl' => 2];

    protected ?string $maxHeight = '280px';

    protected ?string $emptyStateHeading = 'No official standings yet';

    protected ?string $emptyStateDescription = 'Points per department appear after the first result is approved.';

    protected string|BackedEnum|null $emptyStateIcon = Heroicon::OutlinedTrophy;

    public static function canView(): bool
    {
        return CurrentStandings::allows(Role::SsgOfficer);
    }

    public function getHeading(): string
    {
        return $this->standings()?->isPercentage() === true ? 'Official overall score by department' : 'Official points by department';
    }

    public function getDescription(): string
    {
        return 'Approved and locked results only. Refreshes every 30 seconds.';
    }

    public function getEmptyState(): View
    {
        return view('filament.widgets.compact-empty-state', [
            'icon' => $this->getEmptyStateIcon(),
            'heading' => $this->getEmptyStateHeading(),
            'description' => $this->getEmptyStateDescription(),
        ]);
    }

    public function getChartAssistiveContent(): ?string
    {
        $standings = $this->standings();

        if (! $standings instanceof StandingsData) {
            return null;
        }

        return implode('. ', array_map(
            static fn (StandingRowData $row): string => $row->departmentCode.' '.StandingsLabels::score($row),
            array_values($standings->rows),
        )).'.';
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
        $standings = $this->standings();

        if (! $standings instanceof StandingsData || $standings->rows === []) {
            return [];
        }

        $rows = array_values($standings->rows);

        return [
            'datasets' => [
                [
                    'label' => $standings->isPercentage() ? 'Official overall score (%)' : 'Official points',
                    'data' => array_map($this->value(...), $rows),
                    'backgroundColor' => array_map($this->color(...), $rows),
                    'borderColor' => array_map($this->color(...), $rows),
                ],
            ],
            'labels' => array_map(static fn (StandingRowData $row): string => $row->departmentCode, $rows),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'scales' => [
                'y' => ['beginAtZero' => true],
            ],
            'plugins' => [
                'legend' => ['display' => false],
            ],
        ];
    }

    private function color(StandingRowData $row): string
    {
        return $row->colorFill !== null && preg_match('/^#[0-9A-Fa-f]{6}$/', $row->colorFill) === 1 ? $row->colorFill : self::FALLBACK_COLOR;
    }

    private function value(StandingRowData $row): float
    {
        return $row->scoreHundredths === null ? $row->totalPointsTenths / 10 : $row->scoreHundredths / 100;
    }

    private function standings(): ?StandingsData
    {
        return resolve(CurrentStandings::class)->official(Role::SsgOfficer);
    }
}
