<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

final readonly class AwardWinnerData
{
    public const int MINIMUM_NAME_LENGTH = 3;

    public const int MAXIMUM_NAME_LENGTH = 100;

    public function __construct(
        public int $editionId,
        public int $awardId,
        public int $teamId,
        public string $winnerName,
    ) {}
}
