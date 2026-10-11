<?php

declare(strict_types=1);

namespace App\Features\Health\Support;

use App\Features\Health\DTOs\ReverbReadingData;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\Repository;

final readonly class ReverbReadings
{
    public const int KEEP_SECONDS = 86400;

    public function __construct(private Repository $cache) {}

    public function latest(): ?ReverbReadingData
    {
        $stored = $this->cache->get(HealthCacheKeys::REVERB_READING);

        if (! is_array($stored)) {
            return null;
        }

        $isReachable = $stored['reachable'] ?? null;
        $checkedAt = $stored['checked_at'] ?? null;

        if (! is_bool($isReachable) || ! is_int($checkedAt)) {
            return null;
        }

        return new ReverbReadingData($isReachable, CarbonImmutable::createFromTimestampUTC($checkedAt));
    }

    public function store(ReverbReadingData $reading): void
    {
        $this->cache->put(
            HealthCacheKeys::REVERB_READING,
            ['reachable' => $reading->isReachable, 'checked_at' => $reading->checkedAt->getTimestamp()],
            self::KEEP_SECONDS,
        );
    }
}
