<?php

declare(strict_types=1);

namespace App\Features\Submissions\DTOs;

use App\Features\Submissions\Enums\VersionState;

final readonly class VolunteerLatestData
{
    public function __construct(
        public ?int $roundId,
        public int $versionNumber,
        public VersionState $state,
        public ?string $rejectionReason,
    ) {}
}
