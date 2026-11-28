<?php

declare(strict_types=1);

namespace App\Features\Scoring\DTOs;

use App\Features\Scoring\Enums\SideOutcome;

final readonly class RoundSideData
{
    public const int FIRST = 1;

    public const int SECOND = 2;

    public const array SIDES = [self::FIRST, self::SECOND];

    public function __construct(
        public int $side,
        public ?int $eventEntryId,
        public ?int $sourceRoundId = null,
        public ?SideOutcome $sourceOutcome = null,
    ) {}

    public function isSourced(): bool
    {
        return $this->sourceRoundId !== null;
    }
}
