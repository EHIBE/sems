<?php

declare(strict_types=1);

namespace App\Shared\Support;

use Carbon\CarbonImmutable;

final class ScenarioClock implements Clock
{
    public function __construct(private CarbonImmutable $current) {}

    public function now(): CarbonImmutable
    {
        return $this->current->utc();
    }

    public function moveTo(CarbonImmutable $moment): void
    {
        $this->current = $moment;
    }
}
