<?php

declare(strict_types=1);

namespace App\Features\Submissions\DTOs;

use App\Features\Submissions\Enums\VersionState;
use Carbon\CarbonImmutable;

final readonly class OfficialResultData
{
    /**
     * @param  array<int, ResultEntryData>  $entries
     * @param  array<int, ResultEntryData>  $previousPublishedEntries  Entries of the version published before this one. Filled for the released view when a correction was published, otherwise empty
     */
    public function __construct(
        public int $eventId,
        public int $versionId,
        public int $versionNumber,
        public VersionState $state,
        public bool $corrected,
        public ?CarbonImmutable $approvedAt,
        public ?CarbonImmutable $releaseAt,
        public ?CarbonImmutable $publishedAt,
        public array $entries,
        public array $previousPublishedEntries = [],
    ) {}
}
