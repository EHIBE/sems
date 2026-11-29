<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

final readonly class AwardeeData
{
    /**
     * @param  string  $awardedOn  A Manila calendar date, Y-m-d
     */
    public function __construct(
        public string $awardTitle,
        public string $eventName,
        public int $teamId,
        public string $winnerName,
        public int $pointsTenths,
        public string $awardedOn,
    ) {}
}
