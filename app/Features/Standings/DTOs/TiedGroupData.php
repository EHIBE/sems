<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

final readonly class TiedGroupData
{
    /**
     * @param  list<int>  $teamIds  Sorted by id
     * @param  array<int, string>  $codesById  Team code keyed by team id
     */
    public function __construct(
        public int $rank,
        public array $teamIds,
        public array $codesById,
    ) {}

    public function key(): string
    {
        return implode(',', $this->teamIds);
    }

    public function label(): string
    {
        return 'Rank '.$this->rank.': '.implode(', ', $this->codesById);
    }
}
