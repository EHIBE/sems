<?php

declare(strict_types=1);

namespace App\Features\Verification\Models\Queries;

use App\Features\Accounts\Contracts\ActorLookup;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\DTOs\ReviewQueueFilterData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\Contracts\PendingReviews;
use App\Features\Verification\DTOs\ReviewQueueFilter;
use App\Features\Verification\DTOs\ReviewQueueRowData;
use App\Features\Verification\Models\Claim;
use App\Features\Verification\Support\QueueAge;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use App\Shared\Support\Clock;

final readonly class ReviewQueue implements PendingReviews
{
    public const int MAX_ROWS = 100;

    public const string FINAL_RANKING = 'Final ranking';

    public function __construct(
        private ResultVersions $versions,
        private EventCatalog $events,
        private RoundCatalog $rounds,
        private ActorLookup $actors,
        private SettingsReader $settings,
        private Clock $clock,
    ) {}

    /**
     * @return list<ReviewQueueRowData> The oldest waiting results of the current edition first, at most MAX_ROWS
     */
    public function rows(ReviewQueueFilter $filter): array
    {
        $events = $this->eventsById();
        $eventIds = $this->eventIdsFor($filter, $events);

        if ($eventIds === []) {
            return [];
        }

        $versions = $this->versions->queue(
            new ReviewQueueFilterData($this->statesFor($filter), $eventIds, $filter->volunteerId),
            self::MAX_ROWS,
        );

        return $this->rowsFor($versions, $events);
    }

    /**
     * @return array<int, string>
     */
    public function categoryOptions(): array
    {
        $options = [];

        foreach ($this->eventsById() as $event) {
            $options[$event->categoryId] = $event->categoryName;
        }

        asort($options);

        return $options;
    }

    /**
     * @return array<int, string>
     */
    public function eventOptions(): array
    {
        $options = [];

        foreach ($this->eventsById() as $event) {
            $options[$event->id] = $event->name;
        }

        return $options;
    }

    /**
     * @return array<int, string> The volunteers who have a result waiting, keyed by user id
     */
    public function volunteerOptions(): array
    {
        $eventIds = array_keys($this->eventsById());

        if ($eventIds === []) {
            return [];
        }

        $creators = [];

        foreach ($this->versions->queue(new ReviewQueueFilterData($this->statesFor(new ReviewQueueFilter), $eventIds), self::MAX_ROWS) as $version) {
            if ($version->createdBy !== null) {
                $creators[$version->createdBy] = $version->createdBy;
            }
        }

        $options = [];

        foreach ($this->actors->byIds(array_values($creators)) as $id => $actor) {
            $options[$id] = $actor->name;
        }

        asort($options);

        return $options;
    }

    /**
     * @return array<int, EventData>
     */
    private function eventsById(): array
    {
        $events = [];

        foreach ($this->events->forCurrentEdition() as $event) {
            $events[$event->id] = $event;
        }

        return $events;
    }

    /**
     * @param  array<int, EventData>  $events
     * @return list<int>
     */
    private function eventIdsFor(ReviewQueueFilter $filter, array $events): array
    {
        $ids = [];

        foreach ($events as $event) {
            if ($filter->eventId !== null && $event->id !== $filter->eventId) {
                continue;
            }

            if ($filter->categoryId !== null && $event->categoryId !== $filter->categoryId) {
                continue;
            }

            $ids[] = $event->id;
        }

        return $ids;
    }

    /**
     * @return array<int, VersionState>
     */
    private function statesFor(ReviewQueueFilter $filter): array
    {
        if ($filter->state === VersionState::Submitted || $filter->state === VersionState::UnderReview) {
            return [$filter->state];
        }

        return [VersionState::Submitted, VersionState::UnderReview];
    }

    /**
     * @param  array<int, ResultVersionData>  $versions
     * @param  array<int, EventData>  $events
     * @return list<ReviewQueueRowData>
     */
    private function rowsFor(array $versions, array $events): array
    {
        if ($versions === []) {
            return [];
        }

        $claims = $this->claimsOf($versions);
        $names = $this->namesOf($versions, $claims);
        $roundNames = $this->roundNamesOf($versions);
        $now = $this->clock->now();
        $rows = [];

        foreach ($versions as $version) {
            $event = $events[$version->eventId] ?? null;

            if (! $event instanceof EventData) {
                continue;
            }

            $claim = $claims[$version->id] ?? null;
            $ageSeconds = $version->submittedAt === null ? 0 : QueueAge::secondsBetween($version->submittedAt, $now);

            $rows[] = new ReviewQueueRowData(
                versionId: $version->id,
                versionNumber: $version->versionNumber,
                eventId: $event->id,
                eventName: $event->name,
                categoryName: $event->categoryName,
                scopeLabel: $version->roundId === null ? self::FINAL_RANKING : ($roundNames[$version->roundId] ?? 'Round #'.$version->roundId),
                state: $version->state,
                submittedAt: $version->submittedAt,
                ageMinutes: intdiv($ageSeconds, 60),
                ageBand: QueueAge::band($ageSeconds, $this->settings->integer(SettingKey::VerificationSlaMinutes, $event->editionId)),
                volunteerName: $version->createdBy === null ? 'System' : ($names[$version->createdBy] ?? 'User #'.$version->createdBy),
                claimedByName: $claim instanceof Claim && ! $claim->hasExpiredAt($now) ? ($names[$claim->claimed_by] ?? 'User #'.$claim->claimed_by) : null,
                claimExpiresAt: $claim instanceof Claim && ! $claim->hasExpiredAt($now) ? $claim->expires_at : null,
                photosExpected: $version->photosExpected,
                photosReceived: $version->photosReceived,
            );
        }

        return $rows;
    }

    /**
     * @param  array<int, ResultVersionData>  $versions
     * @return array<int, Claim>
     */
    private function claimsOf(array $versions): array
    {
        $ids = array_map(static fn (ResultVersionData $version): int => $version->id, array_values($versions));
        $claims = [];

        foreach (Claim::query()->whereIn('result_version_id', $ids)->get() as $claim) {
            $claims[$claim->result_version_id] = $claim;
        }

        return $claims;
    }

    /**
     * @param  array<int, ResultVersionData>  $versions
     * @param  array<int, Claim>  $claims
     * @return array<int, string>
     */
    private function namesOf(array $versions, array $claims): array
    {
        $userIds = [];

        foreach ($versions as $version) {
            if ($version->createdBy !== null) {
                $userIds[$version->createdBy] = $version->createdBy;
            }
        }

        foreach ($claims as $claim) {
            $userIds[$claim->claimed_by] = $claim->claimed_by;
        }

        $names = [];

        foreach ($this->actors->byIds(array_values($userIds)) as $id => $actor) {
            $names[$id] = $actor->name;
        }

        return $names;
    }

    /**
     * @param  array<int, ResultVersionData>  $versions
     * @return array<int, string> Name of every round that has a waiting result, keyed by round id
     */
    private function roundNamesOf(array $versions): array
    {
        $eventIds = [];

        foreach ($versions as $version) {
            if ($version->roundId !== null) {
                $eventIds[$version->eventId] = $version->eventId;
            }
        }

        $names = [];

        foreach ($this->rounds->forEvents(array_values($eventIds)) as $rounds) {
            foreach ($rounds as $round) {
                $names[$round->id] = $round->name;
            }
        }

        return $names;
    }
}
