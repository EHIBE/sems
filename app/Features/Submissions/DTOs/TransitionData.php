<?php

declare(strict_types=1);

namespace App\Features\Submissions\DTOs;

use App\Features\Submissions\Enums\VersionTransition;
use Carbon\CarbonImmutable;

final readonly class TransitionData
{
    public function __construct(
        public int $versionId,
        public int $expectedVersionNumber,
        public VersionTransition $transition,
        public ?CarbonImmutable $releaseAt = null,
        public ?string $reason = null,
        public bool $withheld = false,
    ) {}
}
