<?php

declare(strict_types=1);

namespace App\Features\Verification\DTOs;

use App\Features\Submissions\DTOs\ResultEntryData;

final readonly class ReopenResultData
{
    /**
     * @param  array<int, ResultEntryData>  $entries  Empty keeps the content of the official version
     */
    public function __construct(
        public int $versionId,
        public int $expectedVersionNumber,
        public ?string $reason,
        public array $entries = [],
    ) {}
}
