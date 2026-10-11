<?php

declare(strict_types=1);

namespace App\Features\Submissions\DTOs;

use App\Features\Submissions\Enums\VersionState;

final readonly class ReviewQueueFilterData
{
    /**
     * @param  array<int, VersionState>  $states
     * @param  array<int, int>  $eventIds  Empty means every event
     */
    public function __construct(
        public array $states,
        public array $eventIds = [],
        public ?int $createdBy = null,
    ) {}
}
