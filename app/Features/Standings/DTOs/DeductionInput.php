<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

final readonly class DeductionInput
{
    public function __construct(
        public int $id,
        public int $eventId,
        public int $teamId,
        public int $pointsTenths,
    ) {}
}
