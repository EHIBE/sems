<?php

declare(strict_types=1);

namespace App\Features\Submissions\Filament\Ssg\Widgets;

use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Filament\Ssg\Resources\ResultMonitorResource;
use App\Features\Submissions\Filament\Support\LatestStateCounts;
use App\Features\Submissions\Filament\Support\ResultListingContext;
use App\Features\Submissions\Filament\Support\ResultsWidgetAccess;
use App\Shared\Filament\EditionLabel;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

final class AwaitingResultsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 5;

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = '30s';

    protected int|string|array $columnSpan = 'full';

    protected int|array|null $columns = ['default' => 2];

    /**
     * @var array<string, int>|null
     */
    private ?array $counts = null;

    private bool $rehearsal = false;

    public static function canView(): bool
    {
        return ResultsWidgetAccess::allows();
    }

    protected function getHeading(): string
    {
        $this->load();

        return EditionLabel::heading('Awaiting results', $this->rehearsal);
    }

    protected function getDescription(): string
    {
        return 'Latest result of each event and round that still needs COA or the venue. Refreshes every 30 seconds.';
    }

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $counts = $this->load();
        $submitted = $counts[VersionState::Submitted->value] ?? 0;
        $underReview = $counts[VersionState::UnderReview->value] ?? 0;
        $rejected = $counts[VersionState::Rejected->value] ?? 0;
        $waiting = $submitted + $underReview;

        return [
            Stat::make('Waiting for COA', (string) $waiting)
                ->icon(Heroicon::OutlinedInboxStack)
                ->description($waiting === 0 ? 'Nothing is waiting for COA' : $submitted.' submitted, '.$underReview.' under review')
                ->descriptionIcon($waiting === 0 ? Heroicon::OutlinedCheckCircle : Heroicon::OutlinedClock)
                ->color($waiting === 0 ? 'success' : 'warning')
                ->extraAttributes(['class' => $waiting === 0 ? 'tabular-nums' : 'tabular-nums ring-2 ring-warning-500 dark:ring-warning-400', 'data-awaiting' => $waiting === 0 ? 'clear' : 'waiting'])
                ->url($this->monitorUrl(null)),
            Stat::make('Sent back', (string) $rejected)
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->description($rejected === 0 ? 'No result is waiting for a new version' : 'Rejected by COA, the venue sends a new version')
                ->descriptionIcon($rejected === 0 ? Heroicon::OutlinedCheckCircle : Heroicon::OutlinedExclamationTriangle)
                ->color($rejected === 0 ? 'gray' : 'danger')
                ->extraAttributes(['class' => 'tabular-nums'])
                ->url($this->monitorUrl(VersionState::Rejected)),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function load(): array
    {
        if ($this->counts !== null) {
            return $this->counts;
        }

        if (! self::canView()) {
            return $this->counts = [];
        }

        $context = resolve(ResultListingContext::class);
        $this->rehearsal = $context->editionIsRehearsal();

        return $this->counts = LatestStateCounts::of($context);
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
