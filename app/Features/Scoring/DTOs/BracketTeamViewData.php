<?php

declare(strict_types=1);

namespace App\Features\Scoring\DTOs;

use App\Features\Scoring\Enums\TeamStanding;

final readonly class BracketTeamViewData
{
    public function __construct(
        public int $entryId,
        public TeamStanding $standing,
        public int $wins,
        public int $losses,
        public ?string $nextMatch,
        public ?int $place = null,
    ) {}
}
