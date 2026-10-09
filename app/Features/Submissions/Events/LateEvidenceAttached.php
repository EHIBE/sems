<?php

declare(strict_types=1);

namespace App\Features\Submissions\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class LateEvidenceAttached implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $editionId,
        public int $eventId,
        public int $versionId,
        public int $attachmentId,
    ) {}
}
