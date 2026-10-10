<?php

declare(strict_types=1);

namespace App\Features\Verification\DTOs;

use App\Features\Scoring\Enums\EntryStatus;

final readonly class ReviewEntryLineData
{
    public function __construct(
        public int $eventEntryId,
        public string $label,
        public EntryStatus $status,
        public ?int $rank,
        public ?int $rawScoreThousandths,
        public ?string $change,
    ) {}
}
