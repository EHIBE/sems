<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

final readonly class TabulationCriterion
{
    public function __construct(
        public int $criterionId,
        public int $weightHundredths,
        public int $maximumThousandths,
    ) {}
}
