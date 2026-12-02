<?php

declare(strict_types=1);

namespace App\Features\Scoring\DTOs;

use App\Features\Scoring\Enums\SideOutcome;

final readonly class PlannedSideData
{
    private function __construct(
        public ?int $entryId,
        public ?int $sourceKey,
        public ?SideOutcome $sourceOutcome,
        public ?int $leagueRank = null,
    ) {}

    public static function entry(int $entryId): self
    {
        return new self($entryId, null, null);
    }

    public static function source(int $matchKey, SideOutcome $outcome): self
    {
        return new self(null, $matchKey, $outcome);
    }

    public static function leagueRank(int $rank): self
    {
        return new self(null, null, null, $rank);
    }

    public function isSourced(): bool
    {
        return $this->sourceKey !== null;
    }

    public function withSourceKey(int $matchKey): self
    {
        return $this->sourceOutcome instanceof SideOutcome ? new self(null, $matchKey, $this->sourceOutcome) : $this;
    }
}
