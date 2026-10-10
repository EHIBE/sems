<?php

declare(strict_types=1);

namespace App\Features\Health\Listeners;

use App\Features\Health\Support\HealthCacheKeys;
use App\Features\PublicRanking\Events\ReleaseCompleted;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Queue\ShouldQueue;

final readonly class RecordReleaseCompleted implements ShouldQueue
{
    public function __construct(private Repository $cache) {}

    public function handle(ReleaseCompleted $event): void
    {
        $this->cache->forever(HealthCacheKeys::releaseCompleted($event->editionId), $event->releasedAt->getTimestamp());
    }
}
