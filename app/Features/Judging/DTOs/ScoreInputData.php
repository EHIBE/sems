<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

final readonly class ScoreInputData
{
    public function __construct(
        public int $eventEntryId,
        public int $criterionId,
        public int $valueThousandths,
    ) {}
}
