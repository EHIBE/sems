<?php

declare(strict_types=1);

namespace App\Features\Submissions\Models\Queries;

use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\DTOs\ReviewQueueFilterData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Models\ResultVersion;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentResultVersions implements ResultVersions
{
    private const int HISTORY_LIMIT = 100;

    private const int QUEUE_MAX_LIMIT = 100;

    public function __construct(private ResultVersionReader $reader) {}

    public function find(int $versionId): ?ResultVersionData
    {
        return $this->reader->find($versionId);
    }

    public function findMany(array $versionIds): array
    {
        return $this->reader->many(array_values(array_unique($versionIds)));
    }

    public function findForUpdate(int $versionId): ?ResultVersionData
    {
        return $this->reader->findForUpdate($versionId);
    }

    public function latestInScope(int $eventId, ?int $roundId): ?ResultVersionData
    {
        $version = $this->scoped($eventId, $roundId)->orderByDesc('version_number')->first();

        return $version instanceof ResultVersion ? $this->reader->map($version) : null;
    }

    public function history(int $eventId, ?int $roundId): array
    {
        $versions = $this->scoped($eventId, $roundId)
            ->orderByDesc('version_number')
            ->limit(self::HISTORY_LIMIT)
            ->get();

        return array_values($this->reader->mapAll($versions->all()));
    }

    public function latestPerScope(int $eventId): array
    {
        return $this->latestPerScopeForEvents([$eventId])[$eventId] ?? [];
    }

    public function latestPerScopeForEvents(array $eventIds): array
    {
        if ($eventIds === []) {
            return [];
        }

        $versions = $this->reader->query()
            ->whereIn('event_id', array_values(array_unique($eventIds)))
            ->whereRaw('version_number = (select max(newer.version_number) from result_versions as newer where newer.event_id = result_versions.event_id and newer.scope_key = result_versions.scope_key)')
            ->get();

        $latest = [];

        foreach ($versions as $version) {
            $latest[$version->event_id][$version->round_id ?? 0] = $this->reader->map($version);
        }

        return $latest;
    }

    public function queue(ReviewQueueFilterData $filter, int $limit = 25): array
    {
        if ($filter->states === []) {
            return [];
        }

        $query = $this->reader->query()
            ->whereIn('state', array_map(static fn (VersionState $state): string => $state->value, $filter->states));

        if ($filter->eventIds !== []) {
            $query->whereIn('event_id', $filter->eventIds);
        }

        if ($filter->createdBy !== null) {
            $query->where('created_by', $filter->createdBy);
        }

        $versions = $query
            ->orderBy('submitted_at')
            ->orderBy('id')
            ->limit(max(1, min($limit, self::QUEUE_MAX_LIMIT)))
            ->get();

        return array_values($this->reader->mapAll($versions->all()));
    }

    public function idsForEvents(array $eventIds): array
    {
        if ($eventIds === []) {
            return [];
        }

        return ResultVersion::query()
            ->whereIn('event_id', array_values(array_unique($eventIds)))
            ->orderBy('id')
            ->get(['id'])
            ->map(static fn (ResultVersion $version): int => $version->id)
            ->all();
    }

    /**
     * @return Builder<ResultVersion>
     */
    private function scoped(int $eventId, ?int $roundId): Builder
    {
        return $this->reader->query()
            ->where('event_id', $eventId)
            ->where('scope_key', $roundId ?? 0);
    }
}
