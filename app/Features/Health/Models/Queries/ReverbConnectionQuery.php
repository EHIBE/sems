<?php

declare(strict_types=1);

namespace App\Features\Health\Models\Queries;

use App\Features\Health\DTOs\HealthCardData;
use App\Features\Health\DTOs\ReverbReadingData;
use App\Features\Health\DTOs\ReverbTargetData;
use App\Features\Health\Enums\HealthStatus;
use App\Features\Health\Support\DisplayTime;
use App\Features\Health\Support\ReverbReadings;
use App\Shared\Support\Clock;

final readonly class ReverbConnectionQuery
{
    public const string NAME = 'Reverb';

    public function __construct(
        private ReverbTargetData $target,
        private ReverbReadings $readings,
        private Clock $clock,
        private DisplayTime $display,
    ) {}

    public function card(): HealthCardData
    {
        if (! $this->target->isBroadcastDriver) {
            return new HealthCardData(
                self::NAME,
                'Not in use',
                HealthStatus::Warning,
                'Broadcasts do not use Reverb, so panels poll the database for notifications.',
                'panels poll for notifications because broadcasts do not use Reverb.',
            );
        }

        $reading = $this->readings->latest();

        if (! $reading instanceof ReverbReadingData) {
            return new HealthCardData(
                self::NAME,
                'Not checked',
                HealthStatus::Warning,
                "Press Refresh to test the connection to {$this->target->address()}.",
                'the connection has not been tested yet.',
            );
        }

        $checked = 'checked '.$this->display->ago($reading->checkedAt, $this->clock->now());

        return $reading->isReachable
            ? new HealthCardData(self::NAME, 'Reachable', HealthStatus::Ok, "Connected to {$this->target->address()}, {$checked}.", "connected, {$checked}.")
            : new HealthCardData(self::NAME, 'Unreachable', HealthStatus::Critical, "Could not connect to {$this->target->address()}, {$checked}. Restart Reverb under supervisor.", "could not connect, {$checked}.");
    }
}
