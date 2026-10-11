<?php

declare(strict_types=1);

namespace App\Features\Scoring\DTOs;

use App\Features\Scoring\Enums\EntryStatus;

final readonly class EntryResultData
{
    public function __construct(
        public int $entryId,
        public EntryStatus $status,
        public ?int $rank,
    ) {}
}
