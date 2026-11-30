<?php

declare(strict_types=1);

namespace App\Features\Verification\Support;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Editions\Exceptions\EditionNotFoundException;
use App\Features\Events\DTOs\EventData;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;

final readonly class ReleaseAt
{
    public function __construct(
        private CurrentEdition $editions,
        private Clock $clock,
    ) {}

    public function for(EventData $event): ?CarbonImmutable
    {
        if (! $event->releasesPublicly()) {
            return null;
        }

        $delay = $event->releaseDelayOverride ?? $this->editionDelay($event->editionId);

        return $this->clock->now()->utc()->addMinutes($delay);
    }

    public function isWithheld(ResultVersionData $version, bool $publish): bool
    {
        return ! $publish && $version->roundId === null;
    }

    private function editionDelay(int $editionId): int
    {
        $edition = $this->editions->find($editionId);

        if (! $edition instanceof EditionData) {
            throw EditionNotFoundException::for($editionId);
        }

        return $edition->releaseDelayMinutes;
    }
}
