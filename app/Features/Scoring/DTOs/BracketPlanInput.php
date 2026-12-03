<?php

declare(strict_types=1);

namespace App\Features\Scoring\DTOs;

final readonly class BracketPlanInput
{
    /**
     * @param  list<int>  $seeding  Event entry ids, seed 1 first
     */
    public function __construct(
        public array $seeding,
        public bool $withThirdPlace = false,
        public bool $hasGrandFinalReset = true,
    ) {}
}
