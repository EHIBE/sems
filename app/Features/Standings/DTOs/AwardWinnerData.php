<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

final readonly class AwardWinnerData
{
    public const int MINIMUM_NAME_LENGTH = 3;

    public const int MAXIMUM_NAME_LENGTH = 100;

    public const int MAXIMUM_NAMES = 10;

    /**
     * @param  list<string>  $winnerNames  The named individuals, none when the team itself wins
     * @param  int  $place  The place of the award the team takes, 1 for a one-winner award
     */
    public function __construct(
        public int $editionId,
        public int $awardId,
        public int $teamId,
        public array $winnerNames,
        public int $place = 1,
    ) {}
}
