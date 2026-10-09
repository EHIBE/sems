<?php

declare(strict_types=1);

namespace App\Features\Editions\DTOs;

use App\Features\Editions\Enums\EditionKind;
use Carbon\CarbonImmutable;

final readonly class SaveEditionData
{
    public function __construct(
        public ?int $id,
        public string $name,
        public int $year,
        public CarbonImmutable $startsOn,
        public CarbonImmutable $endsOn,
        public int $releaseDelayMinutes,
        public EditionKind $kind,
    ) {}
}
