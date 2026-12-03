<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\DTOs;

use App\Features\Directory\DTOs\CategoryData;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Standings\DTOs\AwardeeData;
use App\Features\Standings\DTOs\StandingsData;
use Carbon\CarbonImmutable;

final readonly class SnapshotInput
{
    /**
     * @param  array<string, string>  $logos  Team logo urls keyed by team code
     * @param  list<AwardeeData>  $awards  The finalized award winners, newest first
     * @param  list<CategoryData>  $categories  The categories the public page may filter by, empty while the organizer keeps the filter off
     */
    public function __construct(
        public StandingsData $standings,
        public EditionData $edition,
        public int $version,
        public CarbonImmutable $generatedAt,
        public bool $final,
        public int $recentLimit,
        public int $noteHours,
        public string $timezone,
        public string $tabulatorLabel,
        public ?CurtainData $curtain = null,
        public array $logos = [],
        public array $awards = [],
        public array $categories = [],
    ) {}
}
