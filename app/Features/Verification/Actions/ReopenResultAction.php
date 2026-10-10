<?php

declare(strict_types=1);

namespace App\Features\Verification\Actions;

use App\Features\Events\Actions\MarkEventLockedAction;
use App\Features\Submissions\Actions\CreateRevisionAction;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\DTOs\RevisionData;
use App\Features\Submissions\Enums\RevisionKind;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\DTOs\ReopenResultData;
use App\Features\Verification\Enums\VerificationDecision;
use App\Features\Verification\Events\ResultReopened;
use App\Features\Verification\Policies\VerificationAbilities;
use App\Features\Verification\Support\ConcurrencyGuard;
use App\Features\Verification\Support\DecisionRecorder;
use App\Features\Verification\Support\DisqualificationAudit;
use App\Features\Verification\Support\ReasonRule;
use App\Features\Verification\Support\Subjects;
use App\Features\Verification\Support\VerificationAuthorizer;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(VerificationAbilities::REOPEN)]
final readonly class ReopenResultAction
{
    public function __construct(
        private VerificationAuthorizer $authorizer,
        private Subjects $subjects,
        private ConcurrencyGuard $concurrency,
        private CreateRevisionAction $revisions,
        private MarkEventLockedAction $eventLock,
        private DisqualificationAudit $disqualifications,
        private DecisionRecorder $decisions,
        private Dispatcher $dispatcher,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, ReopenResultData $input): ResultVersionData
    {
        $userId = $this->authorizer->authorize($actor, 'reopen', VerificationAbilities::REOPEN, AuditSubject::ResultVersion, $input->versionId);
        $reason = ReasonRule::required($input->reason, ReasonRule::REOPEN_MINIMUM, 'justification');

        return $this->database->transaction(fn (): ResultVersionData => $this->reopen($actor, $userId, $input, $reason));
    }

    private function reopen(ActorData $actor, int $userId, ReopenResultData $input, string $reason): ResultVersionData
    {
        $source = $this->subjects->version($input->versionId);
        $event = $this->subjects->event($source->eventId);

        $this->concurrency->ensure($source, $input->expectedVersionNumber, [VersionState::Approved, VersionState::Locked]);

        $reopened = $this->revisions->execute($actor, new RevisionData(
            sourceVersionId: $source->id,
            expectedVersionNumber: $input->expectedVersionNumber,
            kind: RevisionKind::Reopened,
            entries: $input->entries,
            remarks: null,
            reason: $reason,
        ));

        if ($source->state === VersionState::Locked) {
            $this->eventLock->execute($actor, $event->id, false);
        }

        $this->disqualifications->record($actor, $event->editionId, $source, $reopened, $reason);
        $this->decisions->record($reopened->id, VerificationDecision::Reopened, $userId, $source->state, VersionState::Reopened, $reason);

        $this->dispatcher->dispatch(new ResultReopened(
            editionId: $event->editionId,
            eventId: $event->id,
            roundId: $reopened->roundId,
            versionId: $reopened->id,
            versionNumber: $reopened->versionNumber,
            reopenedByUserId: $userId,
            reason: $reason,
        ));

        return $reopened;
    }
}
