<?php

declare(strict_types=1);

namespace App\Features\Verification\DTOs;

use App\Features\Events\DTOs\EventData;
use App\Features\Submissions\DTOs\AttachmentData;
use App\Features\Submissions\DTOs\ForfeitReportData;
use App\Features\Submissions\DTOs\ResultVersionData;
use Carbon\CarbonImmutable;

final readonly class ReviewDetailData
{
    /**
     * @param  list<ReviewEntryLineData>  $entries
     * @param  list<AttachmentData>  $photos  Photos of every version of the scope, oldest version first
     * @param  list<DecisionData>  $decisions  Decisions of every version of the scope, oldest first
     * @param  list<ReviewVersionLineData>  $versions  Every version of the scope, newest first
     * @param  list<ForfeitReportData>  $pendingForfeits
     * @param  array<int, string>  $actorNames
     * @param  array<int, string>  $entryLabels  Label of every entry of the event, keyed by event entry id
     */
    public function __construct(
        public ResultVersionData $version,
        public EventData $event,
        public string $scopeLabel,
        public string $volunteerName,
        public array $entries,
        public array $photos,
        public array $decisions,
        public array $versions,
        public array $pendingForfeits,
        public array $actorNames,
        public array $entryLabels,
        public bool $photosWaived,
        public ?string $claimedByName,
        public ?int $claimedById,
        public ?CarbonImmutable $claimExpiresAt,
        public bool $claimActive,
    ) {}
}
