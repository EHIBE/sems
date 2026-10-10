<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\DTOs;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final readonly class UpcomingReleaseData
{
    public function __construct(
        public int $eventId,
        public string $eventName,
        public string $categoryName,
        public CarbonImmutable $releaseAt,
        public bool $corrected,
    ) {}

    public function isDue(CarbonImmutable $now): bool
    {
        return ! $this->releaseAt->greaterThan($now);
    }

    public function countdown(CarbonImmutable $now): string
    {
        $span = $this->releaseAt->diffForHumans(['other' => $now, 'syntax' => CarbonInterface::DIFF_ABSOLUTE, 'parts' => 2]);

        return $this->isDue($now)
            ? 'Due '.$span.' ago, goes out on the next release run'
            : 'Goes out in '.$span;
    }
}
