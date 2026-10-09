<?php

declare(strict_types=1);

namespace App\Features\Submissions\DTOs;

use Carbon\CarbonImmutable;

final readonly class VolunteerResultsPageData
{
    /**
     * @param  array<int, VolunteerResultData>  $items
     */
    public function __construct(
        public array $items,
        public ?string $nextCursor,
        public ?CarbonImmutable $latestChangeAt,
    ) {}
}
