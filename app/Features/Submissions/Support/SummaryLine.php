<?php

declare(strict_types=1);

namespace App\Features\Submissions\Support;

use App\Features\Scoring\Enums\EntryStatus;

final readonly class SummaryLine
{
    public function __construct(
        public string $code,
        public EntryStatus $status,
        public ?int $rank,
    ) {}
}
