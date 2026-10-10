<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

use App\Features\Judging\Enums\JudgeMethod;

final readonly class JudgingSetupData
{
    /**
     * @param  list<CriterionData>  $criteria  In sequence order
     */
    public function __construct(
        public int $id,
        public int $eventId,
        public JudgeMethod $method,
        public ?ScaleData $scale,
        public array $criteria,
    ) {}

    public function isReadyForScoring(): bool
    {
        return $this->scale instanceof ScaleData && $this->criteria !== [];
    }
}
