<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

use Carbon\CarbonImmutable;

final readonly class JudgeRoundData
{
    /**
     * @param  list<RoundEntryData>  $entries  In performance order
     * @param  list<CriterionData>  $criteria  In sequence order
     */
    public function __construct(
        public int $id,
        public string $name,
        public array $entries,
        public array $criteria,
        public ScaleData $scale,
        public bool $isLocked,
        public ?CarbonImmutable $lockedAt,
    ) {}
}
