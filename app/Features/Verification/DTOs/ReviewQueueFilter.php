<?php

declare(strict_types=1);

namespace App\Features\Verification\DTOs;

use App\Features\Submissions\Enums\VersionState;

final readonly class ReviewQueueFilter
{
    public function __construct(
        public ?int $categoryId = null,
        public ?int $eventId = null,
        public ?VersionState $state = null,
        public ?int $volunteerId = null,
    ) {}
}
