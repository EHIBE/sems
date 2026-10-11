<?php

declare(strict_types=1);

namespace App\Features\Notifications\Tests\Support;

use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;

final readonly class FrozenClock implements Clock
{
    public function __construct(private CarbonImmutable $now) {}

    public function now(): CarbonImmutable
    {
        return $this->now;
    }
}
