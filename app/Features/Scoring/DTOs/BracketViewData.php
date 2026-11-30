<?php

declare(strict_types=1);

namespace App\Features\Scoring\DTOs;

use App\Features\Scoring\Enums\BracketSide;

final readonly class BracketViewData
{
    /**
     * @param  list<BracketMatchViewData>  $matches  In play order
     * @param  array<int, BracketTeamViewData>  $teams  Keyed by entry id
     * @param  array<int, int>  $places  The place of each entry once every match is settled, keyed by entry id; empty before
     * @param  list<LeagueRowData>  $league  The round robin table, best first; empty for a knockout
     */
    public function __construct(
        public array $matches,
        public array $teams,
        public array $places,
        public array $league,
        public bool $isWhatIf,
    ) {}

    public function isComplete(): bool
    {
        return $this->places !== [];
    }

    /**
     * @return list<BracketMatchViewData>
     */
    public function inBracket(BracketSide ...$brackets): array
    {
        return array_values(array_filter($this->matches, static fn (BracketMatchViewData $match): bool => in_array($match->bracket, $brackets, true)));
    }
}
