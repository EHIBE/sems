<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

final readonly class AwardeeData
{
    /**
     * @param  list<string>  $winnerNames  The named individuals, none when the team itself wins
     * @param  string  $awardedOn  A Manila calendar date, Y-m-d
     */
    public function __construct(
        public string $awardTitle,
        public string $eventName,
        public int $teamId,
        public array $winnerNames,
        public int $pointsTenths,
        public string $awardedOn,
    ) {}
}
