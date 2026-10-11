<?php

declare(strict_types=1);

namespace App\Features\Health\Listeners;

use App\Features\Health\Support\HealthCacheKeys;
use App\Features\Standings\Events\StandingsRecomputed;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Queue\ShouldQueue;

final readonly class RecordStandingsRecomputed implements ShouldQueue
{
    public function __construct(private Repository $cache) {}

    public function handle(StandingsRecomputed $event): void
    {
        $this->cache->forever(HealthCacheKeys::standingsRecomputed($event->editionId), $event->computedAt->getTimestamp());
    }
}
