<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

use App\Features\Standings\Enums\DeductionKind;

final readonly class SegmentDeductionData
{
    public function __construct(
        public DeductionKind $kind,
        public int $pointsTenths,
        public int $percentHundredths,
    ) {}
}
