<?php

declare(strict_types=1);

namespace App\Features\Submissions\DTOs;

use App\Features\Submissions\Enums\RevisionKind;
use Carbon\CarbonImmutable;

final readonly class RevisionData
{
    /**
     * @param  array<int, ResultEntryData>  $entries
     */
    public function __construct(
        public int $sourceVersionId,
        public int $expectedVersionNumber,
        public RevisionKind $kind,
        public array $entries,
        public ?string $remarks,
        public ?CarbonImmutable $releaseAt = null,
        public ?string $reason = null,
        public bool $withheld = false,
    ) {}
}
