<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

use Carbon\CarbonImmutable;

final readonly class StandingEventData
{
    /**
     * @param  array<int, EventRankData>  $ranks  Displayed ranks of the counted version, best first
     * @param  array<int, EventRankData>  $previousRanks  Displayed ranks of the version published before a correction, otherwise empty
     */
    public function __construct(
        public int $eventId,
        public string $eventName,
        public string $categoryName,
        public int $versionId,
        public int $versionNumber,
        public bool $corrected,
        public ?CarbonImmutable $releasedAt,
        public array $ranks,
        public array $previousRanks,
    ) {}
}
