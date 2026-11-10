<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Widgets;

use App\Features\Submissions\Enums\VersionState;
use App\Filament\Components\Concerns\ResultsWidgetAccess;
use App\Filament\Components\Queries\LatestStateCounts;
use App\Filament\Components\Queries\ResultListingContext;
use App\Filament\Organizer\Resources\ResultMonitor\ResultMonitorResource;
use App\Shared\Settings\BrandingLabel;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Widget;

/**
 * @phpstan-type ReadingRow array{label: string, value: string, detail: string, tone: ?string, icon: Heroicon, url: ?string, loud: bool, attributes: array<string, string>}
 */
final class AwaitingResultsWidget extends Widget
{
    protected static ?int $sort = 5;

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = '30s';

    protected string $view = 'filament.widgets.reading-rows';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return ResultsWidgetAccess::allows();
    }

    /**
     * @return array{heading: string, description: string, pollingInterval: ?string, rows: list<ReadingRow>}
     */
    protected function getViewData(): array
    {
        return [
            'heading' => 'Awaiting results',
            'description' => 'Latest result of each event and round that still needs '.BrandingLabel::tabulator().' or the venue. Refreshes every 30 seconds.',
            'pollingInterval' => $this->pollingInterval,
            'rows' => $this->rows(),
        ];
    }

    /**
     * @return list<ReadingRow>
     */
    private function rows(): array
    {
        $counts = self::canView() ? LatestStateCounts::of(resolve(ResultListingContext::class)) : [];
        $submitted = $counts[VersionState::Submitted->value] ?? 0;
        $underReview = $counts[VersionState::UnderReview->value] ?? 0;
        $rejected = $counts[VersionState::Rejected->value] ?? 0;
        $waiting = $submitted + $underReview;
        $tabulator = BrandingLabel::tabulator();

        return [
            [
                'label' => 'Waiting for '.$tabulator,
                'value' => (string) $waiting,
                'detail' => $waiting === 0 ? 'Nothing is waiting for '.$tabulator : $submitted.' submitted, '.$underReview.' under review',
                'tone' => $waiting === 0 ? 'success' : 'warning',
                'icon' => $waiting === 0 ? Heroicon::OutlinedCheckCircle : Heroicon::OutlinedClock,
                'url' => $this->monitorUrl(null),
                'loud' => false,
                'attributes' => ['data-awaiting' => $waiting === 0 ? 'clear' : 'waiting'],
            ],
            [
                'label' => 'Sent back',
                'value' => (string) $rejected,
                'detail' => $rejected === 0 ? 'No result is waiting for a new version' : 'Rejected by '.$tabulator.', the venue sends a new version',
                'tone' => $rejected === 0 ? null : 'danger',
                'icon' => $rejected === 0 ? Heroicon::OutlinedArrowUturnLeft : Heroicon::OutlinedExclamationTriangle,
                'url' => $this->monitorUrl(VersionState::Rejected),
                'loud' => false,
                'attributes' => [],
            ],
        ];
    }

    private function monitorUrl(?VersionState $state): ?string
    {
        if (! self::canView() || ! ResultMonitorResource::canViewAny()) {
            return null;
        }

        return $state instanceof VersionState
            ? ResultMonitorResource::getUrl('index', ['filters' => ['state' => ['value' => $state->value]]])
            : ResultMonitorResource::getUrl();
    }
}
