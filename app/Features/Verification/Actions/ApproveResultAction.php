<?php

declare(strict_types=1);

namespace App\Features\Verification\Actions;

use App\Features\Events\DTOs\EventData;
use App\Features\Submissions\Actions\TransitionResultVersionAction;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\DTOs\TransitionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Enums\VersionTransition;
use App\Features\Verification\DTOs\ApproveResultData;
use App\Features\Verification\Enums\VerificationDecision;
use App\Features\Verification\Events\ResultApproved;
use App\Features\Verification\Policies\VerificationAbilities;
use App\Features\Verification\Support\Claims;
use App\Features\Verification\Support\ConcurrencyGuard;
use App\Features\Verification\Support\DecisionRecorder;
use App\Features\Verification\Support\OfficialScope;
use App\Features\Verification\Support\PhotoGuard;
use App\Features\Verification\Support\PreviousOfficial;
use App\Features\Verification\Support\ReleaseAt;
use App\Features\Verification\Support\Subjects;
use App\Features\Verification\Support\VerificationAuthorizer;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(VerificationAbilities::APPROVE)]
final readonly class ApproveResultAction
{
    public function __construct(
        private VerificationAuthorizer $authorizer,
        private Subjects $subjects,
        private ConcurrencyGuard $concurrency,
        private Claims $claims,
        private PhotoGuard $photos,
        private ReleaseAt $releaseAt,
        private PreviousOfficial $previous,
        private OfficialScope $official,
        private TransitionResultVersionAction $transition,
        private DecisionRecorder $decisions,
        private Dispatcher $dispatcher,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, ApproveResultData $input): ResultVersionData
    {
        $userId = $this->authorizer->authorize($actor, 'approve', VerificationAbilities::APPROVE, AuditSubject::ResultVersion, $input->versionId);

        return $this->database->transaction(fn (): ResultVersionData => $this->approve($actor, $userId, $input));
    }

    private function approve(ActorData $actor, int $userId, ApproveResultData $input): ResultVersionData
    {
        $version = $this->subjects->lockedVersion($input->versionId);
        $event = $this->subjects->event($version->eventId);

        if ($version->state === VersionState::Reopened) {
            return $this->approveRevision($actor, $userId, $input, $version, $event);
        }

        $this->concurrency->ensure($version, $input->expectedVersionNumber, VersionTransition::Approve->allowedFrom());
        $this->claims->ensureAvailableTo($version, $userId);
        $this->photos->ensureReady($version);

        $withheld = $this->releaseAt->isWithheld($version, $input->publish, $event);
        $releaseAt = $withheld ? null : $this->releaseAt->for($event);
        $approved = $this->transition->execute($actor, new TransitionData($version->id, $input->expectedVersionNumber, VersionTransition::Approve, $releaseAt, withheld: $withheld));

        $this->claims->drop($approved->id);
        $this->official->adopt($actor, $approved, $event->editionId);
        $this->decisions->record($approved->id, VerificationDecision::Approved, $userId, VersionState::UnderReview, VersionState::Approved);
        $this->announce($userId, $approved, $event, $releaseAt, $approved->createdBy);

        return $approved;
    }

    private function approveRevision(ActorData $actor, int $userId, ApproveResultData $input, ResultVersionData $version, EventData $event): ResultVersionData
    {
        $this->concurrency->ensure($version, $input->expectedVersionNumber, VersionTransition::ApproveRevision->allowedFrom());
        $this->photos->ensureReady($version);

        $previous = $this->previous->of($version);
        $withheld = $this->releaseAt->isWithheld($version, $input->publish, $event);
        $releaseAt = $withheld ? null : $this->releaseAt->for($event);
        $approved = $this->transition->execute($actor, new TransitionData($version->id, $input->expectedVersionNumber, VersionTransition::ApproveRevision, $releaseAt, withheld: $withheld));

        $this->decisions->record($approved->id, VerificationDecision::ReopenApproved, $userId, VersionState::Reopened, VersionState::Approved);

        if ($previous instanceof ResultVersionData) {
            $this->previous->supersede($actor, $previous, $approved);
        }

        $this->official->adopt($actor, $approved, $event->editionId);
        $this->announce($userId, $approved, $event, $releaseAt, $previous->createdBy ?? $approved->createdBy);

        return $approved;
    }

    private function announce(int $userId, ResultVersionData $approved, EventData $event, ?CarbonImmutable $releaseAt, ?int $volunteerUserId): void
    {
        $this->dispatcher->dispatch(new ResultApproved(
            editionId: $event->editionId,
            eventId: $event->id,
            roundId: $approved->roundId,
            versionId: $approved->id,
            versionNumber: $approved->versionNumber,
            approvedByUserId: $userId,
            volunteerUserId: $volunteerUserId,
            releaseAt: $releaseAt,
            corrected: $approved->corrected,
        ));
    }
}
