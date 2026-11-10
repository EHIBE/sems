<?php

declare(strict_types=1);

namespace App\Features\Verification\DTOs;

use App\Features\Submissions\DTOs\ResultEntryData;

final readonly class CorrectResultData
{
    /**
     * @param  array<int, ResultEntryData>  $entries
     */
    public function __construct(
        public int $versionId,
        public int $expectedVersionNumber,
        public array $entries,
        public ?string $reason,
        public ?string $remarks = null,
        public bool $publish = true,
    ) {}
}
