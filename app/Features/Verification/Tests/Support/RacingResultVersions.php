<?php

declare(strict_types=1);

namespace App\Features\Verification\Tests\Support;

use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\DTOs\ReviewQueueFilterData;

final readonly class RacingResultVersions implements ResultVersions
{
    public function __construct(
        private ResultVersions $inner,
        private ClaimRace $race,
    ) {}

    public function find(int $versionId): ?ResultVersionData
    {
        return $this->inner->find($versionId);
    }

    public function findMany(array $versionIds): array
    {
        return $this->inner->findMany($versionIds);
    }

    public function findForUpdate(int $versionId): ?ResultVersionData
    {
        $this->race->fire();

        return $this->inner->findForUpdate($versionId);
    }

    public function latestInScope(int $eventId, ?int $roundId): ?ResultVersionData
    {
        return $this->inner->latestInScope($eventId, $roundId);
    }

    public function history(int $eventId, ?int $roundId): array
    {
        return $this->inner->history($eventId, $roundId);
    }

    public function latestPerScope(int $eventId): array
    {
        return $this->inner->latestPerScope($eventId);
    }

    public function latestPerScopeForEvents(array $eventIds): array
    {
        return $this->inner->latestPerScopeForEvents($eventIds);
    }

    public function queue(ReviewQueueFilterData $filter, int $limit = 25): array
    {
        return $this->inner->queue($filter, $limit);
    }

    public function idsForEvents(array $eventIds): array
    {
        return $this->inner->idsForEvents($eventIds);
    }
}
