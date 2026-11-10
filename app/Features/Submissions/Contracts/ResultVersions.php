<?php

declare(strict_types=1);

namespace App\Features\Submissions\Contracts;

use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\DTOs\ReviewQueueFilterData;

interface ResultVersions
{
    public function find(int $versionId): ?ResultVersionData;

    /**
     * @param  array<int, int>  $versionIds
     * @return array<int, ResultVersionData> Keyed by version id. Unknown ids are absent
     */
    public function findMany(array $versionIds): array;

    public function findForUpdate(int $versionId): ?ResultVersionData;

    public function latestInScope(int $eventId, ?int $roundId): ?ResultVersionData;

    /**
     * @return array<int, ResultVersionData> Newest first
     */
    public function history(int $eventId, ?int $roundId): array;

    /**
     * @return array<int, ResultVersionData> The newest version of each scope of the event, keyed by round id (0 for the final ranking)
     */
    public function latestPerScope(int $eventId): array;

    /**
     * @param  array<int, int>  $eventIds
     * @return array<int, array<int, ResultVersionData>> latestPerScope() of each event, keyed by event id. Events with no result version are absent
     */
    public function latestPerScopeForEvents(array $eventIds): array;

    /**
     * @return array<int, ResultVersionData> Oldest submission first
     */
    public function queue(ReviewQueueFilterData $filter, int $limit = 25): array;

    /**
     * @param  array<int, int>  $eventIds
     * @return array<int, int> The id of every result version of those events in any state, lowest id first, without a limit
     */
    public function idsForEvents(array $eventIds): array;
}
