<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

use Carbon\CarbonImmutable;

final readonly class DeductionRowData
{
    /**
     * @param  int|null  $eventId  The event it takes points from, null when it takes them from a category total
     * @param  int|null  $categoryId  The category whose total it takes points from, null when it takes them from one event
     */
    public function __construct(
        public int $id,
        public ?int $eventId,
        public int $teamId,
        public int $pointsTenths,
        public string $reason,
        public int $recordedBy,
        public ?CarbonImmutable $recordedAt,
        public ?int $categoryId = null,
    ) {}
}
