<?php

declare(strict_types=1);

namespace App\Features\Standings\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class DeductionReported implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $editionId,
        public int $eventId,
        public int $teamId,
        public int $deductionReportId,
        public int $pointsTenths,
        public string $guidelineArticle,
        public ?int $percentHundredths = null,
    ) {}
}
