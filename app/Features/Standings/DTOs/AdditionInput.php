<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

final readonly class AdditionInput
{
    /**
     * @param  string  $awardedOn  A Manila calendar date, Y-m-d
     */
    public function __construct(
        public int $id,
        public int $teamId,
        public ?int $eventId,
        public string $awardedOn,
        public int $pointsTenths,
    ) {}
}
