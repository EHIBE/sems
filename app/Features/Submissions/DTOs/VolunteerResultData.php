<?php

declare(strict_types=1);

namespace App\Features\Submissions\DTOs;

final readonly class VolunteerResultData
{
    public function __construct(
        public ResultVersionData $version,
        public ?string $rejectionReason = null,
    ) {}
}
