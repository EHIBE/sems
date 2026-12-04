<?php

declare(strict_types=1);

namespace App\Features\Editions\DTOs;

use Carbon\CarbonImmutable;

final readonly class CreateRehearsalEditionData
{
    public function __construct(
        public string $name,
        public int $year,
        public CarbonImmutable $startsOn,
        public CarbonImmutable $endsOn,
        public int $releaseDelayMinutes,
        public ?int $copyFromEditionId = null,
    ) {}
}
