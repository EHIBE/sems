<?php

declare(strict_types=1);

namespace App\Features\Verification\Tests\Support;

use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;

final class FrozenClock implements Clock
{
    public function __construct(private CarbonImmutable $now) {}

    public function now(): CarbonImmutable
    {
        return $this->now;
    }

    public function advance(string $interval): void
    {
        $this->now = $this->now->modify($interval);
    }
}
