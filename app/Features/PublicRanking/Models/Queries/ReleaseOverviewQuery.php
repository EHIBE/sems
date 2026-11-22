<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Models\Queries;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\PublicRanking\DTOs\PublishedSnapshotData;
use App\Features\PublicRanking\DTOs\ReleaseOverviewData;
use App\Features\PublicRanking\DTOs\UpcomingReleaseData;
use App\Features\PublicRanking\Enums\ReleaseFreshness;
use App\Features\Standings\Contracts\StandingsQuery;
use App\Features\Standings\DTOs\StandingEventData;
use App\Features\Standings\DTOs\StandingsData;
use App\Features\Standings\Enums\StandingView;
use App\Features\Submissions\Contracts\OfficialResults;
use App\Features\Submissions\DTOs\OfficialResultData;
use App\Features\Submissions\Enums\ResultView;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;

final readonly class ReleaseOverviewQuery
{
    public function __construct(
        private CurrentEdition $editions,
        private StandingsQuery $standings,
        private OfficialResults $results,
        private PublicSnapshotLocator $snapshots,
        private SettingsReader $settings,
        private Clock $clock,
        private StandingsCurtainQuery $curtains,
    ) {}

    public function current(): ?ReleaseOverviewData
    {
        $edition = $this->editions->resolve();

        if (! $edition instanceof EditionData) {
            return null;
        }

        $now = $this->clock->now();
        $events = $this->events($edition);
        $official = $this->results->forEvents(array_keys($events), ResultView::Official);
        $waiting = [];
        $released = 0;
        $withheld = 0;

        foreach ($events as $eventId => $event) {
            $result = $official[$eventId] ?? null;

            if (! $result instanceof OfficialResultData) {
                continue;
            }

            if ($result->publishedAt instanceof CarbonImmutable) {
                $released++;

                continue;
            }

            if (! $result->releaseAt instanceof CarbonImmutable) {
                $withheld++;

                continue;
            }

            $waiting[] = new UpcomingReleaseData($eventId, $event->eventName, $event->categoryName, $result->releaseAt, $result->corrected);
        }

        usort($waiting, static fn (UpcomingReleaseData $left, UpcomingReleaseData $right): int => [$left->releaseAt->getTimestamp(), $left->eventId] <=> [$right->releaseAt->getTimestamp(), $right->eventId]);

        $snapshot = $edition->isRehearsal() ? null : $this->snapshots->newest($edition->id);
        $lastReleasedAt = $snapshot instanceof PublishedSnapshotData ? $this->generatedAt($snapshot) : null;
        $oldestDueAt = $this->oldestDue($waiting, $now);

        return new ReleaseOverviewData(
            editionId: $edition->id,
            editionName: $edition->name,
            isRehearsal: $edition->isRehearsal(),
            waiting: $waiting,
            releasedCount: $released,
            withheldCount: $withheld,
            lastReleasedAt: $lastReleasedAt,
            snapshotVersion: $snapshot instanceof PublishedSnapshotData ? $snapshot->version : null,
            oldestDueAt: $oldestDueAt,
            freshness: $this->freshness($edition, $oldestDueAt, $lastReleasedAt, $now),
            asOf: $now,
            curtain: $edition->isRehearsal() ? null : $this->curtains->forEdition($edition->id),
        );
    }

    /**
     * @return array<int, StandingEventData>
     */
    private function events(EditionData $edition): array
    {
        $standings = $this->standings->latest($edition->id, StandingView::Official);

        if (! $standings instanceof StandingsData) {
            return [];
        }

        $events = [];

        foreach ($standings->events as $event) {
            $events[$event->eventId] = $event;
        }

        return $events;
    }

    /**
     * @param  list<UpcomingReleaseData>  $waiting
     */
    private function oldestDue(array $waiting, CarbonImmutable $now): ?CarbonImmutable
    {
        foreach ($waiting as $release) {
            if ($release->isDue($now)) {
                return $release->releaseAt;
            }
        }

        return null;
    }

    private function freshness(EditionData $edition, ?CarbonImmutable $oldestDueAt, ?CarbonImmutable $lastReleasedAt, CarbonImmutable $now): ReleaseFreshness
    {
        if ($edition->isRehearsal()) {
            return ReleaseFreshness::NotPublished;
        }

        if ($oldestDueAt instanceof CarbonImmutable) {
            $lagSeconds = $now->getTimestamp() - $oldestDueAt->getTimestamp();
            $thresholdSeconds = $this->settings->integer(SettingKey::HealthReleaseLagMinutes) * 60;

            return $lagSeconds > $thresholdSeconds ? ReleaseFreshness::Late : ReleaseFreshness::Overdue;
        }

        return $lastReleasedAt instanceof CarbonImmutable ? ReleaseFreshness::UpToDate : ReleaseFreshness::NotReleased;
    }

    private function generatedAt(PublishedSnapshotData $snapshot): ?CarbonImmutable
    {
        $generated = $snapshot->payload['generated_at'] ?? null;

        if (! is_string($generated)) {
            return null;
        }

        try {
            return CarbonImmutable::parse($generated);
        } catch (InvalidFormatException) {
            return null;
        }
    }
}
