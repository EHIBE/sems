<?php

declare(strict_types=1);

namespace App\Features\Scoring\DTOs;

use App\Features\Events\Enums\ForfeitPolicy;

final readonly class ValidateRankingInput
{
    /**
     * @param  array<int, EntryResultData>  $entries
     */
    public function __construct(
        public array $entries,
        public ForfeitPolicy $forfeitPolicy,
    ) {}
}
