<?php

declare(strict_types=1);

namespace App\Features\Verification\DTOs;

final readonly class AwardSuggestionData
{
    public function __construct(
        public int $entryId,
        public int $scoreThousandths,
        public int $rank,
    ) {}
}
