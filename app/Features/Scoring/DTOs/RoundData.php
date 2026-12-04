<?php

declare(strict_types=1);

namespace App\Features\Scoring\DTOs;

use App\Features\Scoring\Enums\BracketSide;
use App\Features\Scoring\Enums\RoundFormat;
use App\Features\Scoring\Enums\RoundKind;
use Carbon\CarbonImmutable;

final readonly class RoundData
{
    /**
     * @param  array<int, int>  $entryOrder  Event entry ids in performance order, and the only entries of a tiebreaker round
     * @param  list<RoundSideData>  $sides  The two sides of a match, side 1 first
     */
    public function __construct(
        public int $id,
        public int $eventId,
        public string $name,
        public int $sequence,
        public RoundKind $kind,
        public ?int $officialVersionId,
        public array $entryOrder,
        public RoundFormat $format = RoundFormat::Ranked,
        public ?int $venueId = null,
        public ?CarbonImmutable $startsAt = null,
        public ?CarbonImmutable $endsAt = null,
        public ?string $dayNumber = null,
        public array $sides = [],
        public ?BracketSide $bracket = null,
        public ?int $bracketRound = null,
        public ?int $bracketPosition = null,
        public bool $isConditional = false,
        public bool $isTiebreaker = false,
        public ?int $weight = null,
    ) {}

    public function isGenerated(): bool
    {
        return $this->bracket instanceof BracketSide;
    }

    public function isElimination(): bool
    {
        return $this->bracket?->isElimination() ?? false;
    }

    public function isMatch(): bool
    {
        return $this->format === RoundFormat::Match;
    }
}
