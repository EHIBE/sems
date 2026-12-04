<?php

declare(strict_types=1);

namespace App\Features\Submissions\Contracts;

use App\Features\Submissions\Support\SummaryInput;

interface ResultSummaries
{
    /**
     * @return SummaryInput|null The parts of the result summary of one version; a version that is not on the feed reads as under review; null for an unknown version or event
     */
    public function forVersion(int $versionId): ?SummaryInput;
}
