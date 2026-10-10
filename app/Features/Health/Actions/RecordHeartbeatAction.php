<?php

declare(strict_types=1);

namespace App\Features\Health\Actions;

use App\Features\Health\Support\HealthCacheKeys;
use App\Shared\Support\Clock;
use Illuminate\Contracts\Cache\Repository;

final readonly class RecordHeartbeatAction
{
    public function __construct(
        private Repository $cache,
        private Clock $clock,
    ) {}

    public function execute(): void
    {
        $this->cache->forever(HealthCacheKeys::HEARTBEAT, $this->clock->now()->getTimestamp());
    }
}
