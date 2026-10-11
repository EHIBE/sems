<?php

declare(strict_types=1);

namespace App\Features\Verification\Actions;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Verification\Models\Claim;
use App\Features\Verification\Models\Decision;
use App\Shared\Rehearsal\PurgeOrder;
use App\Shared\Rehearsal\RehearsalPurger;

#[PurgeOrder(15)]
final readonly class PurgeVerificationAction implements RehearsalPurger
{
    private const int CHUNK_SIZE = 500;

    public function __construct(
        private EventCatalog $events,
        private ResultVersions $versions,
    ) {}

    public function execute(int $editionId): void
    {
        foreach (array_chunk(array_values($this->events->allIdsForEdition($editionId)), self::CHUNK_SIZE) as $eventIds) {
            foreach (array_chunk(array_values($this->versions->idsForEvents($eventIds)), self::CHUNK_SIZE) as $versionIds) {
                Claim::query()->whereIn('result_version_id', $versionIds)->delete();
                Decision::query()->whereIn('result_version_id', $versionIds)->delete();
            }
        }
    }
}
