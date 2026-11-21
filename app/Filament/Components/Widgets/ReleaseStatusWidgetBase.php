<?php

declare(strict_types=1);

namespace App\Filament\Components\Widgets;

use App\Features\PublicRanking\DTOs\CurtainData;
use App\Features\PublicRanking\DTOs\ReleaseOverviewData;
use App\Features\PublicRanking\Enums\ReleaseFreshness;
use App\Features\PublicRanking\Models\Queries\ReleaseOverviewQuery;
use App\Features\PublicRanking\Support\PublicSnapshotSettings;
use App\Filament\Components\Concerns\ReleaseWidgetAccess;
use App\Shared\Settings\BrandingLabel;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Widget;

/**
 * @phpstan-type ReadingRow array{label: string, value: string, detail: string, tone: ?string, icon: Heroicon, url: ?string, newTab: bool, loud: bool, attributes: array<string, string>}
 */
abstract class ReleaseStatusWidgetBase extends Widget
{
    protected ?string $pollingInterval = '30s';

    protected string $view = 'filament.widgets.reading-rows';

    protected int|string|array $columnSpan = 'full';

    private ReleaseOverviewQuery $overview;

    private PublicSnapshotSettings $settings;

    public static function canView(): bool
    {
        return ReleaseWidgetAccess::allows('viewReleaseStatus');
    }

    public function boot(ReleaseOverviewQuery $overview, PublicSnapshotSettings $settings): void
    {
        $this->overview = $overview;
        $this->settings = $settings;
    }

    /**
     * @return array{heading: string, description: string, pollingInterval: ?string, rows: list<ReadingRow>}
     */
    protected function getViewData(): array
    {
        return [
            'heading' => 'Release status',
            'description' => 'When the public ranking page was last updated and what is still waiting.',
            'pollingInterval' => $this->pollingInterval,
            'rows' => $this->rows(),
        ];
    }

    /**
     * @return list<ReadingRow>
     */
    private function rows(): array
    {
        $overview = ReleaseWidgetAccess::allows('viewReleaseStatus') ? $this->overview->current() : null;

        if (! $overview instanceof ReleaseOverviewData) {
            return [$this->row('Public release', 'Unavailable', 'There is no current edition to report on.', null, Heroicon::OutlinedMinusCircle)];
        }

        if ($overview->isRehearsal) {
            return [$this->rehearsal($overview)];
        }

        $rows = [
            $this->lastRelease($overview),
            $this->freshness($overview),
            $this->results($overview),
        ];

        return $overview->curtain instanceof CurtainData ? [$this->curtain($overview->curtain), ...$rows] : $rows;
    }

    /**
     * @return ReadingRow
     */
    private function curtain(CurtainData $curtain): array
    {
        $reveal = $curtain->revealAt instanceof CarbonImmutable
            ? 'Reveal at '.$curtain->revealAt->setTimezone($this->settings->timezone)->format('j M Y, H:i').' Manila time.'
            : BrandingLabel::tabulator().' reveals them from the tabulator panel.';

        return $this->row(
            'Public standings',
            'Hidden ('.$curtain->mode->getLabel().')',
            $reveal.' Do not post the standings until they are revealed.',
            'warning',
            Heroicon::OutlinedEyeSlash,
        );
    }

    /**
     * @return ReadingRow
     */
    private function rehearsal(ReleaseOverviewData $overview): array
    {
        $count = $overview->totalCount();

        return $this->row(
            'Public release',
            ReleaseFreshness::NotPublished->getLabel(),
            'Rehearsal editions are not published. '.$count.($count === 1 ? ' approved final ranking stays' : ' approved final rankings stay').' off the public page.',
            null,
            ReleaseFreshness::NotPublished->getIcon(),
        );
    }

    /**
     * @return ReadingRow
     */
    private function lastRelease(ReleaseOverviewData $overview): array
    {
        $hasRun = $overview->snapshotVersion !== null;

        return [
            ...$this->row(
                'Last release',
                $this->time($overview->lastReleasedAt),
                $hasRun ? 'Public snapshot version '.$overview->snapshotVersion : 'No release has run yet.',
                null,
                $hasRun ? Heroicon::OutlinedDocumentText : Heroicon::OutlinedMinusCircle,
            ),
            'url' => route('home'),
            'newTab' => true,
        ];
    }

    /**
     * @return ReadingRow
     */
    private function freshness(ReleaseOverviewData $overview): array
    {
        $freshness = $overview->freshness;
        $value = $overview->lastReleasedAt instanceof CarbonImmutable
            ? $overview->lastReleasedAt->diffForHumans(['other' => $overview->asOf, 'syntax' => CarbonInterface::DIFF_RELATIVE_TO_NOW, 'parts' => 1])
            : $freshness->getLabel();

        return $this->row(
            'Snapshot freshness',
            $value,
            $this->freshnessText($freshness, $overview),
            $this->tone($freshness->getColor()),
            $freshness->getIcon(),
        );
    }

    private function freshnessText(ReleaseFreshness $freshness, ReleaseOverviewData $overview): string
    {
        if (($freshness === ReleaseFreshness::Overdue || $freshness === ReleaseFreshness::Late) && $overview->oldestDueAt instanceof CarbonImmutable) {
            $span = $overview->oldestDueAt->diffForHumans(['other' => $overview->asOf, 'syntax' => CarbonInterface::DIFF_ABSOLUTE, 'parts' => 1]);

            return $freshness->getLabel().': the oldest waiting release was due '.$span.' ago.';
        }

        return $freshness->getLabel();
    }

    /**
     * @return ReadingRow
     */
    private function results(ReleaseOverviewData $overview): array
    {
        $isDone = $overview->waitingCount() === 0 && $overview->withheldCount === 0;
        $withheld = $overview->withheldCount === 0 ? '' : ', '.$overview->withheldCount.' not published';

        return $this->row(
            'Results released',
            $overview->releasedCount.' of '.$overview->totalCount(),
            $overview->waitingCount().' waiting for release'.$withheld,
            $isDone ? 'success' : 'info',
            $isDone ? Heroicon::OutlinedCheckCircle : Heroicon::OutlinedClock,
        );
    }

    private function tone(string $color): ?string
    {
        return in_array($color, ['danger', 'warning', 'success', 'info'], true) ? $color : null;
    }

    /**
     * @return ReadingRow
     */
    private function row(string $label, string $value, string $detail, ?string $tone, Heroicon $icon): array
    {
        return [
            'label' => $label,
            'value' => $value,
            'detail' => $detail,
            'tone' => $tone,
            'icon' => $icon,
            'url' => null,
            'newTab' => false,
            'loud' => $tone === 'danger',
            'attributes' => [],
        ];
    }

    private function time(?CarbonImmutable $moment): string
    {
        return $moment instanceof CarbonImmutable
            ? $moment->setTimezone($this->settings->timezone)->format('j M Y, H:i')
            : 'None yet';
    }
}
