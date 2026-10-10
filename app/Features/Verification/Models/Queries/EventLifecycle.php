<?php

declare(strict_types=1);

namespace App\Features\Verification\Models\Queries;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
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
        $rows = [];

        foreach (array_slice($matching, ($page - 1) * $perPage, $perPage) as $event) {
            $rows[$event->id] = $this->row($event);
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

    private function row(EventData $event): LifecycleRowData
    {
        $latest = $this->versions->latestPerScope($event->id)[0] ?? null;
        $official = $event->officialVersionId === null ? null : $this->versions->find($event->officialVersionId);
        $official = $official instanceof ResultVersionData && $official->state->isOfficial() ? $official : null;

        $sessions = $latest instanceof ResultVersionData || $official instanceof ResultVersionData ? [] : $this->events->sessions($event->id);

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
