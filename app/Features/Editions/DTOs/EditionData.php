<?php

declare(strict_types=1);

namespace App\Features\Editions\DTOs;

use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Enums\EditionStatus;
use Carbon\CarbonImmutable;

final readonly class EditionData
{
    public function __construct(
        public int $id,
        public string $name,
        public int $year,
        public CarbonImmutable $startsOn,
        public CarbonImmutable $endsOn,
        public EditionStatus $status,
        public EditionKind $kind,
        public int $releaseDelayMinutes,
    ) {}

    public function isRehearsal(): bool
    {
        return $this->kind === EditionKind::Rehearsal;
    }
}
