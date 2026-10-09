<?php

declare(strict_types=1);

namespace App\Features\Submissions\DTOs;

use App\Features\Scoring\Enums\EntryStatus;

final readonly class ResultEntryData
{
    public function __construct(
        public int $eventEntryId,
        public EntryStatus $status,
        public ?int $rank,
        public ?int $rawScoreThousandths,
    ) {}
}
