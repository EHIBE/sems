<?php

declare(strict_types=1);

namespace App\Features\Verification\Support;

use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;

final readonly class DisqualificationAudit
{
    public function __construct(private AuditRecorder $audit) {}

    public function record(ActorData $actor, int $editionId, ResultVersionData $before, ResultVersionData $after, string $reason): bool
    {
        $entryIds = EntryChanges::becoming($before->entries, $after->entries, EntryStatus::Disqualified);

        foreach ($entryIds as $entryId) {
            $this->audit->execute(new AuditEntryData(
                action: AuditAction::EntryDisqualified,
                actor: $actor,
                subject: AuditSubject::ResultVersion,
                subjectId: $after->id,
                editionId: $editionId,
                before: ['event_entry_id' => $entryId, 'status' => $this->statusOf($before->entries, $entryId)],
                after: ['event_entry_id' => $entryId, 'status' => EntryStatus::Disqualified->value, 'version_number' => $after->versionNumber],
                reason: $reason,
            ));
        }

        return $entryIds !== [];
    }

    /**
     * @param  array<int, ResultEntryData>  $entries
     */
    private function statusOf(array $entries, int $entryId): ?string
    {
        foreach ($entries as $entry) {
            if ($entry->eventEntryId === $entryId) {
                return $entry->status->value;
            }
        }

        return null;
    }
}
