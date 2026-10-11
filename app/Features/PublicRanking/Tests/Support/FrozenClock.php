<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Tests\Support;

use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;

final class FrozenClock implements Clock
{
    public function __construct(private CarbonImmutable $now) {}

    public static function at(string $moment = '2026-12-14 08:00:00'): self
    {
        $clock = new self(CarbonImmutable::parse($moment, 'UTC'));

        app()->instance(Clock::class, $clock);

        return $clock;
    }

    public function now(): CarbonImmutable
    {
        return $this->now;
    }

    public function advanceSeconds(int $seconds): void
    {
        $this->now = $this->now->addSeconds($seconds);
    }
}
