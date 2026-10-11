<?php

declare(strict_types=1);

namespace App\Features\Scoring\Tests\Support;

use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Scoring\DTOs\EntryResultData;

final readonly class RankingScenario
{
    /**
     * @param  list<EntryResultData>  $entries
     * @param  array<int, int>  $tenthsByRank
     */
    public function __construct(
        public array $entries,
        public array $tenthsByRank,
        public ForfeitPolicy $validUnder,
    ) {}
}
