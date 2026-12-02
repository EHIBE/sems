<?php

declare(strict_types=1);

namespace App\Features\Submissions\DTOs;

use App\Features\Scoring\Enums\EntryStatus;

final readonly class ResultEntryData
{
    /**
     * @param  list<int>|null  $periodScores  The score of this side in each period played, in order
     */
    public function __construct(
        public int $eventEntryId,
        public EntryStatus $status,
        public ?int $rank,
        public ?int $rawScoreThousandths,
        public ?array $periodScores = null,
    ) {}
}
