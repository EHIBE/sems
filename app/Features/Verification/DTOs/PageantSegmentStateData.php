<?php

declare(strict_types=1);

namespace App\Features\Verification\DTOs;

use App\Features\Events\DTOs\EventData;
use App\Features\Submissions\DTOs\ResultVersionData;

final readonly class PageantSegmentStateData
{
    public function __construct(
        public EventData $segment,
        public ?ResultVersionData $version,
        public ?PageantSegmentScoresData $scores,
    ) {}

    public function isApproved(): bool
    {
        return $this->segment->officialVersionId !== null && $this->version?->id === $this->segment->officialVersionId;
    }
}
