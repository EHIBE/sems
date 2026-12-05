<?php

declare(strict_types=1);

namespace App\Features\Submissions\Models\Queries;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\Enums\RoundFormat;
use App\Features\Submissions\Contracts\ResultSummaries;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Support\RawScore;
use App\Features\Submissions\Support\SummaryInput;
use App\Features\Submissions\Support\SummaryLine;
use App\Features\Submissions\Support\SummaryTag;

final readonly class EloquentResultSummaries implements ResultSummaries
{
    public function __construct(
        private ResultVersions $versions,
        private EventCatalog $events,
        private RoundCatalog $rounds,
    ) {}

    public function forVersion(int $versionId): ?SummaryInput
    {
        $version = $this->versions->find($versionId);
        $event = $version instanceof ResultVersionData ? $this->events->find($version->eventId) : null;

        if (! $version instanceof ResultVersionData || ! $event instanceof EventData) {
            return null;
        }

        $round = $version->roundId === null ? null : $this->rounds->find($version->roundId);
        $tag = SummaryTag::of($version->state, $version->corrected) ?? SummaryTag::UnderReview;

        return new SummaryInput(
            eventName: $event->name,
            categoryName: $event->categoryName,
            scopeLabel: $version->roundId === null ? null : ($round->name ?? 'Round #'.$version->roundId),
            tag: $tag,
            lines: $this->lines($event, $version),
            at: $tag === SummaryTag::Submitted ? $version->submittedAt : $version->approvedAt,
            releaseAt: $version->releaseAt,
            isMatch: $round?->format === RoundFormat::Match,
            periodLabel: $event->match->periodLabel,
            regularPeriods: $event->match->extraPeriodLabel === null ? 0 : max($event->match->periodCount, $event->match->finalPeriodCount),
            sideLabels: $event->match->sideLabels,
        );
    }

    /**
     * @return list<SummaryLine>
     */
    private function lines(EventData $event, ResultVersionData $version): array
    {
        $entries = [];

        foreach ($this->events->entries($event->id) as $entry) {
            $entries[$entry->id] = $entry;
        }

        $lines = [];

        foreach ($version->entries as $result) {
            $entry = $entries[$result->eventEntryId] ?? null;
            $score = RawScore::toNumber($result->rawScoreThousandths);
            $lines[] = new SummaryLine($entry?->code() ?? '?', $result->status, $result->rank, $score === null ? null : (string) $score, $result->periodScores, $entry?->colorFill);
        }

        return $lines;
    }
}
