<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

final readonly class AdditionInput
{
    /**
     * @param  string  $awardedOn  A Manila calendar date, Y-m-d
     * @param  bool  $isAward  An award winner's addition counts in every view at once. Any other addition counts only where the deliberation applies deductions
     */
    public function __construct(
        public int $id,
        public int $teamId,
        public ?int $eventId,
        public string $awardedOn,
        public int $pointsTenths,
        public bool $isAward = false,
    ) {}
}
