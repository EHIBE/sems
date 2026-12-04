<?php

declare(strict_types=1);

namespace App\Features\Standings\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class DeductionReported implements ShouldDispatchAfterCommit
{
    /**
     * @param  int|null  $eventId  The event it takes points from, null when it takes them from a category total
     * @param  int|null  $categoryId  The category whose total it takes points from, null when it takes them from one event
     */
    public function __construct(
        public int $editionId,
        public ?int $eventId,
        public int $teamId,
        public int $deductionReportId,
        public int $pointsTenths,
        public string $guidelineArticle,
        public ?int $percentHundredths = null,
        public ?int $categoryId = null,
        public bool $isAddition = false,
    ) {}
}
