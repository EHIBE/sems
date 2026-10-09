<?php

declare(strict_types=1);

namespace App\Features\Submissions\Support;

use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Models\ResultVersion;
use App\Shared\Audit\AuditAction;
use App\Shared\Authorization\ActorData;

final readonly class VersionSuperseder
{
    public function __construct(private VersionAuditor $auditor) {}

    public function supersede(ActorData $actor, ResultVersion $old, ResultVersion $replacement, ?int $editionId, ?string $reason = null): void
    {
        $before = ['version_number' => $old->version_number, 'state' => $old->state->value];

        $old->state = VersionState::Superseded;
        $old->save();

        $this->auditor->changed(
            AuditAction::ResultSuperseded,
            $actor,
            $old,
            $editionId,
            $before,
            ['version_number' => $old->version_number, 'state' => VersionState::Superseded->value, 'superseded_by_version_number' => $replacement->version_number],
            $reason,
        );
    }
}
