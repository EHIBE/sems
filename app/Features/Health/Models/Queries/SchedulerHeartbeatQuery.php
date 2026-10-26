<?php

declare(strict_types=1);

namespace App\Features\Health\Models\Queries;

use App\Features\Health\DTOs\HealthCardData;
use App\Features\Health\Enums\HealthStatus;
use App\Features\Health\Support\DisplayTime;
use App\Features\Health\Support\HealthCacheKeys;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\Repository;

final readonly class SchedulerHeartbeatQuery
{
    public const string NAME = 'Scheduler';

    public function __construct(
        private Repository $cache,
        private SettingsReader $settings,
        private Clock $clock,
        private DisplayTime $display,
    ) {}

    public function card(): HealthCardData
    {
        $staleMinutes = $this->settings->integer(SettingKey::HealthSchedulerStaleMinutes);
        $tick = $this->lastTick();

        if (! $tick instanceof CarbonImmutable) {
            return new HealthCardData(
                self::NAME,
                'No tick yet',
                HealthStatus::Warning,
                "The scheduler has not recorded a tick. Check that cron runs schedule:run every minute. Alert after {$staleMinutes} minutes without a tick.",
                'the scheduler has not recorded a tick.',
            );
        }

        $now = $this->clock->now();
        $isStale = $now->getTimestamp() - $tick->getTimestamp() > $staleMinutes * 60;

        return new HealthCardData(
            self::NAME,
            $this->display->ago($tick, $now),
            $isStale ? HealthStatus::Critical : HealthStatus::Ok,
            'Last tick '.$this->display->format($tick).". Alert after {$staleMinutes} minutes without a tick.",
            $isStale ? "no tick in the last {$staleMinutes} minutes." : "the last tick came within the last {$staleMinutes} minutes.",
        );
    }

    private function lastTick(): ?CarbonImmutable
    {
        $stored = $this->cache->get(HealthCacheKeys::HEARTBEAT);

        return is_int($stored) ? CarbonImmutable::createFromTimestampUTC($stored) : null;
    }
}
