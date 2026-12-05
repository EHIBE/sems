<?php

declare(strict_types=1);

namespace App\Features\Verification\DTOs;

use App\Features\Scoring\Enums\EntryStatus;

final readonly class ReviewEntryLineData
{
    /**
     * @param  list<int>|null  $periodScores  The score of this side in each period played
     * @param  string|null  $side  Government or Opposition when the event names its match sides, in the order the result lists them
     */
    public function __construct(
        public int $eventEntryId,
        public string $label,
        public EntryStatus $status,
        public ?int $rank,
        public ?int $rawScoreThousandths,
        public ?string $change,
        public ?array $periodScores = null,
        public ?string $side = null,
    ) {}
}
