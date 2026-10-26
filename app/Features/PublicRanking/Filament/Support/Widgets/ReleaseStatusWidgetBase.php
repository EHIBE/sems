<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Filament\Support\Widgets;

use App\Features\PublicRanking\DTOs\ReleaseOverviewData;
use App\Features\PublicRanking\Enums\ReleaseFreshness;
use App\Features\PublicRanking\Filament\Support\ReleaseWidgetAccess;
use App\Features\PublicRanking\Models\Queries\ReleaseOverviewQuery;
use App\Features\PublicRanking\Support\PublicSnapshotSettings;
use App\Shared\Filament\EditionLabel;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

abstract class ReleaseStatusWidgetBase extends StatsOverviewWidget
{
    protected ?string $pollingInterval = '30s';

    protected int|string|array $columnSpan = 'full';

    private ReleaseOverviewQuery $overview;

    private PublicSnapshotSettings $settings;

    private ?ReleaseOverviewData $loaded = null;

    private bool $hasLoaded = false;

    public static function canView(): bool
    {
        return ReleaseWidgetAccess::allows('viewReleaseStatus');
    }

    public function boot(ReleaseOverviewQuery $overview, PublicSnapshotSettings $settings): void
    {
        $this->overview = $overview;
        $this->settings = $settings;
    }

    protected function getHeading(): ?string
    {
        return EditionLabel::heading('Release status', $this->isRehearsal());
    }

    protected function getDescription(): ?string
    {
        return 'When the public ranking page was last updated and what is still waiting.';
    }

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $overview = $this->read();

        if (! $overview instanceof ReleaseOverviewData) {
            return [
                Stat::make('Release status', 'Unavailable')
                    ->description('There is no current edition to report on.')
                    ->descriptionIcon(Heroicon::OutlinedMinusCircle)
                    ->icon(Heroicon::OutlinedMegaphone)
                    ->color('gray'),
            ];
        }

        if ($overview->isRehearsal) {
            return [$this->rehearsal($overview)];
        }

        return [
            $this->lastRelease($overview),
            $this->freshness($overview),
            $this->results($overview),
        ];
    }

    private function read(): ?ReleaseOverviewData
    {
        if (! $this->hasLoaded) {
            $this->loaded = ReleaseWidgetAccess::allows('viewReleaseStatus') ? $this->overview->current() : null;
            $this->hasLoaded = true;
        }

        return $this->loaded;
    }

    private function isRehearsal(): bool
    {
        $overview = $this->read();

        return $overview instanceof ReleaseOverviewData && $overview->isRehearsal;
    }

    private function rehearsal(ReleaseOverviewData $overview): Stat
    {
        return Stat::make('Public release', ReleaseFreshness::NotPublished->getLabel())
            ->icon(Heroicon::OutlinedMegaphone)
            ->description('Rehearsal editions are not published. '.$overview->totalCount().($overview->totalCount() === 1 ? ' approved final ranking stays' : ' approved final rankings stay').' off the public page.')
            ->descriptionIcon(Heroicon::OutlinedNoSymbol)
            ->color('gray')
            ->extraAttributes(['class' => 'tabular-nums']);
    }

    private function lastRelease(ReleaseOverviewData $overview): Stat
    {
        $stat = Stat::make('Last release', $this->time($overview->lastReleasedAt))
            ->icon(Heroicon::OutlinedMegaphone)
            ->extraAttributes(['class' => 'tabular-nums'])
            ->url(route('home'), shouldOpenInNewTab: true);

        if ($overview->snapshotVersion === null) {
            return $stat->description('No release has run yet.')->descriptionIcon(Heroicon::OutlinedMinusCircle)->color('gray');
        }

        return $stat
            ->description('Public snapshot version '.$overview->snapshotVersion)
            ->descriptionIcon(Heroicon::OutlinedDocumentText)
            ->color('primary');
    }

    private function freshness(ReleaseOverviewData $overview): Stat
    {
        $freshness = $overview->freshness;
        $value = $overview->lastReleasedAt instanceof CarbonImmutable
            ? $overview->lastReleasedAt->diffForHumans(['other' => $overview->asOf, 'syntax' => CarbonInterface::DIFF_RELATIVE_TO_NOW, 'parts' => 1])
            : $freshness->getLabel();

        return Stat::make('Snapshot freshness', $value)
            ->icon(Heroicon::OutlinedClock)
            ->extraAttributes(['class' => 'tabular-nums'])
            ->description($this->freshnessText($freshness, $overview))
            ->descriptionIcon($freshness->getIcon())
            ->color($freshness->getColor());
    }

    private function freshnessText(ReleaseFreshness $freshness, ReleaseOverviewData $overview): string
    {
        if (($freshness === ReleaseFreshness::Overdue || $freshness === ReleaseFreshness::Late) && $overview->oldestDueAt instanceof CarbonImmutable) {
            $span = $overview->oldestDueAt->diffForHumans(['other' => $overview->asOf, 'syntax' => CarbonInterface::DIFF_ABSOLUTE, 'parts' => 1]);

            return $freshness->getLabel().': the oldest waiting release was due '.$span.' ago.';
        }

        return $freshness->getLabel();
    }

    private function results(ReleaseOverviewData $overview): Stat
    {
        return Stat::make('Results released', $overview->releasedCount.' of '.$overview->totalCount())
            ->icon(Heroicon::OutlinedTrophy)
            ->extraAttributes(['class' => 'tabular-nums'])
            ->description($overview->waitingCount().' waiting for release')
            ->descriptionIcon($overview->waitingCount() === 0 ? Heroicon::OutlinedCheckCircle : Heroicon::OutlinedClock)
            ->color($overview->waitingCount() === 0 ? 'success' : 'info');
    }

    private function time(?CarbonImmutable $moment): string
    {
        return $moment instanceof CarbonImmutable
            ? $moment->setTimezone($this->settings->timezone)->format('j M Y, H:i')
            : 'None yet';
    }
}
