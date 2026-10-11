<?php

declare(strict_types=1);

namespace App\Features\Verification\Support;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Editions\Exceptions\EditionNotFoundException;
use App\Features\Events\DTOs\EventData;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;

final readonly class ReleaseAt
{
    public function __construct(
        private CurrentEdition $editions,
        private Clock $clock,
    ) {}

    public function for(EventData $event): CarbonImmutable
    {
        $delay = $event->releaseDelayOverride ?? $this->editionDelay($event->editionId);

        return $this->clock->now()->utc()->addMinutes($delay);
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
