<?php

declare(strict_types=1);

namespace App\Features\Scoring\DTOs;

final readonly class MatchResultData
{
    /**
     * @param  array<int, int|null>  $ranks  The rank of each entry of the match, keyed by entry id; null for a walkover or no show
     * @param  array<int, int|null>  $scores  The raw score of each entry in thousandths, keyed by entry id
     */
    public function __construct(
        public array $ranks,
        public array $scores = [],
    ) {}

    public function isDraw(): bool
    {
        return count($this->ranks) === 2 && array_values($this->ranks) === [1, 1];
    }

    public function winner(): ?int
    {
        if (count($this->ranks) !== 2 || $this->isDraw()) {
            return null;
        }

        $winner = array_search(1, $this->ranks, true);

        return is_int($winner) ? $winner : null;
    }

    public function loser(): ?int
    {
        $winner = $this->winner();

        if ($winner === null) {
            return null;
        }

        foreach (array_keys($this->ranks) as $entryId) {
            if ($entryId !== $winner) {
                return $entryId;
            }
        }

        return null;
    }

    public function scoreOf(int $entryId): ?int
    {
        return $this->scores[$entryId] ?? null;
    }
}
