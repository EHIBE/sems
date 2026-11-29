<?php

declare(strict_types=1);

namespace App\Features\Scoring\DTOs;

use App\Features\Scoring\Enums\BracketSide;

final readonly class PlannedMatchData
{
    /**
     * @param  int  $key  The play order of the match in its plan, from 1
     */
    public function __construct(
        public int $key,
        public string $name,
        public BracketSide $bracket,
        public int $bracketRound,
        public int $bracketPosition,
        public bool $isConditional,
        public PlannedSideData $first,
        public PlannedSideData $second,
    ) {}
}
