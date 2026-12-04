<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

final readonly class RoundScoreInput
{
    /**
     * @param  array<int, int>  $totalsThousandths  The judged total out of 100 of each entry in this round, keyed by entry id
     */
    public function __construct(
        public int $roundId,
        public ?int $weight,
        public array $totalsThousandths,
    ) {}
}
