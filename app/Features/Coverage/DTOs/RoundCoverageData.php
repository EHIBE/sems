<?php

declare(strict_types=1);

namespace App\Features\Coverage\DTOs;

use App\Features\Coverage\Enums\EditorialStatus;

final readonly class RoundCoverageData
{
    /**
     * @param  list<string>  $writers
     * @param  list<string>  $photojournalists
     * @param  list<int>  $staffIds
     */
    public function __construct(
        public int $roundId,
        public array $writers,
        public array $photojournalists,
        public array $staffIds,
        public EditorialStatus $status,
        public ?string $postUrl,
    ) {}

    public function isCovered(): bool
    {
        return $this->writers !== [] && $this->photojournalists !== [];
    }
}
