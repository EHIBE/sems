<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\DTOs;

use App\Features\PublicRanking\Enums\ReleaseOutcome;

final readonly class ReleaseResultData
{
    public function __construct(
        public ReleaseOutcome $outcome,
        public ?int $editionId,
        public ?int $version,
        public int $versionsReleased,
    ) {}

    public static function idle(): self
    {
        return new self(ReleaseOutcome::Idle, null, null, 0);
    }
}
