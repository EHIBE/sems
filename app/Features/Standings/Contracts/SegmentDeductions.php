<?php

declare(strict_types=1);

namespace App\Features\Standings\Contracts;

use App\Features\Standings\DTOs\SegmentDeductionData;

interface SegmentDeductions
{
    /**
     * @param  list<int>  $segmentIds
     * @return array<int, array<int, list<SegmentDeductionData>>> Segment event id to team id to the approved deductions
     */
    public function approvedFor(array $segmentIds): array;
}
