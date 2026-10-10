<?php

declare(strict_types=1);

namespace App\Features\Verification\Support;

use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\Enums\VerificationDecision;
use App\Features\Verification\Models\Decision;
use App\Shared\Support\Clock;

final readonly class DecisionRecorder
{
    public function __construct(private Clock $clock) {}

    public function record(
        int $versionId,
        VerificationDecision $decision,
        ?int $decidedBy,
        ?VersionState $from,
        ?VersionState $to,
        ?string $reason = null,
    ): void {
        Decision::query()->create([
            'result_version_id' => $versionId,
            'decided_by' => $decidedBy,
            'decision' => $decision,
            'from_state' => $from,
            'to_state' => $to,
            'reason' => $reason,
            'created_at' => $this->clock->now()->utc(),
        ]);
    }
}
