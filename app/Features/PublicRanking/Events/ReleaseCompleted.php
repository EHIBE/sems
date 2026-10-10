<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Events;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class ReleaseCompleted implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $editionId,
        public int $version,
        public int $versionsReleased,
        public CarbonImmutable $releasedAt,
    ) {}
}
