<?php

declare(strict_types=1);

namespace App\Features\Submissions\Filament\Ssg\Widgets;

use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Filament\Ssg\Resources\ResultMonitorResource;
use App\Features\Submissions\Filament\Support\LatestVersionPerScope;
use App\Features\Submissions\Filament\Support\ResultListingContext;
use App\Features\Submissions\Filament\Support\ResultsWidgetAccess;
use App\Features\Submissions\Models\ResultVersion;
use App\Shared\Filament\EditionLabel;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

final class ResultsByStateChart extends ChartWidget
{
    protected static ?int $sort = 30;

    protected ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '280px';

    protected string $color = 'primary';

    protected ?string $emptyStateHeading = 'No results submitted yet';

    protected ?string $emptyStateDescription = 'Once volunteers submit results, the latest version of each event is counted here by state.';

    private ?bool $rehearsal = null;

    public static function canView(): bool
    {
        return ResultsWidgetAccess::allows();
    }

    public function getHeading(): string
    {
        return EditionLabel::heading('Results by state', $this->isRehearsal());
    }

    public function getDescription(): string|Htmlable
    {
        $text = EditionLabel::description('Latest result version of each event and round, grouped by where it stands in review.', $this->isRehearsal());

        if (! ResultMonitorResource::canViewAny()) {
            return $text;
        }

        return new HtmlString(e($text).' <a href="'.e(ResultMonitorResource::getUrl()).'" style="text-decoration: underline;">Open the result monitor</a>');
    }

    public function getEmptyStateIcon(): Heroicon
    {
        return Heroicon::OutlinedChartBar;
    }

    protected function getType(): string
    {
        return 'bar';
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

        $counts = $this->countsByState();

        if (array_sum($counts) === 0) {
            return [];
        }

        $labels = [];
        $series = [];

        foreach ($this->states() as $state) {
            $labels[] = $state->getLabel();
            $series[] = $counts[$state->value] ?? 0;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Results',
                    'data' => $series,
                ],
            ],
            'labels' => $labels,
        ];
    }

    /**
     * @return list<VersionState>
     */
    private function states(): array
    {
        return [
            VersionState::Submitted,
            VersionState::UnderReview,
            VersionState::Approved,
            VersionState::Locked,
            VersionState::Rejected,
            VersionState::Reopened,
        ];
    }

    /**
     * @return array<string, int>
     */
    private function countsByState(): array
    {
        $context = resolve(ResultListingContext::class);
        $this->rehearsal = $context->editionIsRehearsal();
        $eventIds = $context->eventIds();

        if ($eventIds === []) {
            return [];
        }

        $counts = [];

        $latest = LatestVersionPerScope::apply(ResultVersion::query()->whereIn('event_id', $eventIds))
            ->get(['id', 'event_id', 'scope_key', 'version_number', 'state']);

        foreach ($latest as $version) {
            $counts[$version->state->value] = ($counts[$version->state->value] ?? 0) + 1;
        }

        return $counts;
    }

    private function isRehearsal(): bool
    {
        $this->rehearsal ??= self::canView() && resolve(ResultListingContext::class)->editionIsRehearsal();

        return $this->rehearsal;
    }
}
