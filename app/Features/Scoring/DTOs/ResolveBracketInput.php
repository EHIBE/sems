<?php

declare(strict_types=1);

namespace App\Features\Scoring\DTOs;

final readonly class ResolveBracketInput
{
    /**
     * @param  list<RoundData>  $rounds  The generated rounds with their sides, in sequence order
     * @param  list<int>  $entryIds  Every entry of the bracket
     * @param  array<int, MatchResultData>  $results  The official result of each round, keyed by round id
     * @param  list<int>  $awaitingApproval  Rounds with a result that is not official yet
     * @param  array<int, int>  $picks  What-if winners: the winning side (1 or 2) of each undecided round, keyed by round id
     */
    public function __construct(
        public array $rounds,
        public array $entryIds,
        public array $results = [],
        public array $awaitingApproval = [],
        public array $picks = [],
    ) {}
}
