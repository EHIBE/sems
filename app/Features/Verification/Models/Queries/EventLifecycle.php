<?php

declare(strict_types=1);

namespace App\Features\Verification\Models\Queries;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Events\DTOs\SessionData;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Verification\DTOs\LifecycleRowData;
use App\Features\Verification\Support\LifecycleStageResolver;
use App\Shared\Support\Clock;
use Illuminate\Pagination\LengthAwarePaginator;

final readonly class EventLifecycle
{
    public const int DEFAULT_PER_PAGE = 25;

    public const int MAX_PER_PAGE = 100;

    public function __construct(
        private EventCatalog $events,
        private ResultVersions $versions,
        private Clock $clock,
    ) {}

    /**
     * @return array<int, string>
     */
    public function categoryOptions(): array
    {
        $options = [];

        foreach ($this->events->forCurrentEdition() as $event) {
            $options[$event->categoryId] = $event->categoryName;
        }

        asort($options);

        return $options;
    }

    /**
     * @return LengthAwarePaginator<int, LifecycleRowData>
     */
    public function page(?int $categoryId, ?string $search, int $page, int $perPage): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));
        $page = max(1, $page);
        $matching = $this->matching($categoryId, $search);
        $events = array_slice($matching, ($page - 1) * $perPage, $perPage);
        $eventIds = array_map(static fn (EventData $event): int => $event->id, $events);
        $latest = $this->versions->latestPerScopeForEvents($eventIds);
        $official = $this->officialVersionsOf($events);
        $sessions = $this->events->sessionsForEvents($this->idsWithoutResult($events, $latest, $official));
        $rows = [];

        foreach ($events as $event) {
            $rows[$event->id] = $this->row($event, $latest[$event->id][0] ?? null, $official[$event->id] ?? null, $sessions[$event->id] ?? []);
        }

        return new LengthAwarePaginator($rows, count($matching), $perPage, $page);
    }

    /**
     * @return list<EventData>
     */
    private function matching(?int $categoryId, ?string $search): array
    {
        $needle = mb_strtolower(trim($search ?? ''));
        $matching = [];

        foreach ($this->events->forCurrentEdition() as $event) {
            if ($categoryId !== null && $event->categoryId !== $categoryId) {
                continue;
            }

            if ($needle !== '' && ! str_contains(mb_strtolower($event->name), $needle)) {
                continue;
            }

            $matching[] = $event;
        }

        return $matching;
    }

    /**
     * @param  list<EventData>  $events
     * @return array<int, ResultVersionData> The official final ranking of each event that has one, keyed by event id
     */
    private function officialVersionsOf(array $events): array
    {
        $pointers = [];

        foreach ($events as $event) {
            if ($event->officialVersionId !== null) {
                $pointers[$event->id] = $event->officialVersionId;
            }
        }

        $versions = $this->versions->findMany(array_values($pointers));
        $official = [];

        foreach ($pointers as $eventId => $versionId) {
            $version = $versions[$versionId] ?? null;

            if ($version instanceof ResultVersionData && $version->state->isOfficial()) {
                $official[$eventId] = $version;
            }
        }

        return $official;
    }

    /**
     * @param  list<EventData>  $events
     * @param  array<int, array<int, ResultVersionData>>  $latest
     * @param  array<int, ResultVersionData>  $official
     * @return list<int>
     */
    private function idsWithoutResult(array $events, array $latest, array $official): array
    {
        $ids = [];

        foreach ($events as $event) {
            if (! isset($latest[$event->id][0]) && ! isset($official[$event->id])) {
                $ids[] = $event->id;
            }
        }

        return $ids;
    }

    /**
     * @param  array<int, SessionData>  $sessions
     */
    private function row(EventData $event, ?ResultVersionData $latest, ?ResultVersionData $official, array $sessions): LifecycleRowData
    {
        return new LifecycleRowData(
            eventId: $event->id,
            eventName: $event->name,
            categoryName: $event->categoryName,
            stage: LifecycleStageResolver::resolve($event, $latest, $official, $sessions, $this->clock->now()),
            latestVersionId: $latest?->id,
            officialVersionId: $official?->id,
            releaseAt: $official?->releaseAt,
            publishedAt: $official?->publishedAt,
            lockedAt: $event->lockedAt,
        );
    }
}
