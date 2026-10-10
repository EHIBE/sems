<?php

declare(strict_types=1);

namespace App\Features\Health\Support;

use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\Repository;

final readonly class BackupQueueMarker
{
    public const int HOLD_SECONDS = 900;

    public function __construct(
        private Repository $cache,
        private Clock $clock,
    ) {}

    public function claim(): bool
    {
        return $this->cache->add(HealthCacheKeys::BACKUP_REQUESTED, $this->clock->now()->getTimestamp(), self::HOLD_SECONDS);
    }

    public function requestedAt(): ?CarbonImmutable
    {
        $requested = $this->cache->get(HealthCacheKeys::BACKUP_REQUESTED);

        return is_int($requested) ? CarbonImmutable::createFromTimestampUTC($requested) : null;
    }

    public function release(): void
    {
        $this->cache->forget(HealthCacheKeys::BACKUP_REQUESTED);
    }
}
