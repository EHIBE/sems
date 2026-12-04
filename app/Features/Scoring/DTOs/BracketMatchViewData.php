<?php

declare(strict_types=1);

namespace App\Features\Scoring\DTOs;

use App\Features\Scoring\Enums\BracketSide;
use App\Features\Scoring\Enums\MatchState;

final readonly class BracketMatchViewData
{
    public function __construct(
        public int $roundId,
        public string $name,
        public BracketSide $bracket,
        public int $bracketRound,
        public int $bracketPosition,
        public bool $isConditional,
        public MatchState $state,
        public BracketSideViewData $first,
        public BracketSideViewData $second,
        public ?int $winnerEntryId = null,
        public ?int $loserEntryId = null,
        public int $number = 0,
    ) {}

    public function numbered(int $number): self
    {
        return new self($this->roundId, $this->name, $this->bracket, $this->bracketRound, $this->bracketPosition, $this->isConditional, $this->state, $this->first, $this->second, $this->winnerEntryId, $this->loserEntryId, $number);
    }

    public function hasEntry(int $entryId): bool
    {
        return $this->first->entryId === $entryId || $this->second->entryId === $entryId;
    }
}
