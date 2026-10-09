<?php

declare(strict_types=1);

namespace App\Features\Submissions\DTOs;

use Carbon\CarbonImmutable;

final readonly class VolunteerResultsQueryData
{
    public const int DEFAULT_LIMIT = 25;

    public const int MAX_LIMIT = 100;

    public function __construct(
        public int $limit = self::DEFAULT_LIMIT,
        public ?string $cursor = null,
        public ?CarbonImmutable $since = null,
    ) {}
}
