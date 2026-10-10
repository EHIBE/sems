<?php

declare(strict_types=1);

namespace App\Features\Verification\Actions;

use App\Features\Submissions\Actions\TransitionResultVersionAction;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\DTOs\TransitionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Enums\VersionTransition;
use App\Features\Verification\DTOs\RejectResultData;
use App\Features\Verification\Enums\VerificationDecision;
use App\Features\Verification\Events\ResultRejected;
use App\Features\Verification\Policies\VerificationAbilities;
use App\Features\Verification\Support\Claims;
use App\Features\Verification\Support\ConcurrencyGuard;
use App\Features\Verification\Support\DecisionRecorder;
use App\Features\Verification\Support\ReasonRule;
use App\Features\Verification\Support\Subjects;
use App\Features\Verification\Support\VerificationAuthorizer;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(VerificationAbilities::REJECT)]
final readonly class RejectResultAction
{
    public function __construct(
        private VerificationAuthorizer $authorizer,
        private Subjects $subjects,
        private ConcurrencyGuard $concurrency,
        private Claims $claims,
        private TransitionResultVersionAction $transition,
        private DecisionRecorder $decisions,
        private Dispatcher $dispatcher,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, RejectResultData $input): ResultVersionData
    {
        $userId = $this->authorizer->authorize($actor, 'reject', VerificationAbilities::REJECT, AuditSubject::ResultVersion, $input->versionId);
        $reason = ReasonRule::required($input->reason, ReasonRule::REJECT_MINIMUM);

        return $this->database->transaction(fn (): ResultVersionData => $this->reject($actor, $userId, $input, $reason));
    }

    private function reject(ActorData $actor, int $userId, RejectResultData $input, string $reason): ResultVersionData
    {
        $version = $this->subjects->lockedVersion($input->versionId);
        $event = $this->subjects->event($version->eventId);

        $this->concurrency->ensure($version, $input->expectedVersionNumber, VersionTransition::Reject->allowedFrom());
        $this->claims->ensureAvailableTo($version, $userId);

        $rejected = $this->transition->execute($actor, new TransitionData($version->id, $input->expectedVersionNumber, VersionTransition::Reject, null, $reason));

        $this->claims->drop($rejected->id);
        $this->decisions->record($rejected->id, VerificationDecision::Rejected, $userId, $version->state, VersionState::Rejected, $reason);

        $this->dispatcher->dispatch(new ResultRejected(
            editionId: $event->editionId,
            eventId: $event->id,
            roundId: $rejected->roundId,
            versionId: $rejected->id,
            versionNumber: $rejected->versionNumber,
            rejectedByUserId: $userId,
            volunteerUserId: $rejected->createdBy,
            reason: $reason,
        ));

        return $rejected;
    }
}
