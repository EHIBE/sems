<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\DTOs;

use App\Features\Editions\DTOs\EditionData;
use App\Features\Standings\DTOs\AwardeeData;
use App\Features\Standings\DTOs\StandingsData;
use Carbon\CarbonImmutable;

final readonly class SnapshotInput
{
    /**
     * @param  array<string, string>  $logos  Team logo urls keyed by team code
     * @param  list<AwardeeData>  $awards  The finalized award winners, newest first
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
    ) {}
}
