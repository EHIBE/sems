<?php

declare(strict_types=1);

namespace App\Features\Verification\Actions;

use App\Features\Events\Actions\MarkEventLockedAction;
use App\Features\Submissions\Actions\TransitionResultVersionAction;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\DTOs\TransitionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Enums\VersionTransition;
use App\Features\Verification\DTOs\DiscardReopenData;
use App\Features\Verification\Enums\VerificationDecision;
use App\Features\Verification\Policies\VerificationAbilities;
use App\Features\Verification\Support\ConcurrencyGuard;
use App\Features\Verification\Support\DecisionRecorder;
use App\Features\Verification\Support\ReasonRule;
use App\Features\Verification\Support\Subjects;
use App\Features\Verification\Support\VerificationAuthorizer;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(VerificationAbilities::DISCARD)]
final readonly class DiscardReopenAction
{
    public function __construct(
        private VerificationAuthorizer $authorizer,
        private Subjects $subjects,
        private ResultVersions $versions,
        private ConcurrencyGuard $concurrency,
        private TransitionResultVersionAction $transition,
        private MarkEventLockedAction $eventLock,
        private DecisionRecorder $decisions,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, DiscardReopenData $input): ResultVersionData
    {
        $userId = $this->authorizer->authorize($actor, 'discard', VerificationAbilities::DISCARD, AuditSubject::ResultVersion, $input->versionId);
        $reason = ReasonRule::required($input->reason);

        return $this->database->transaction(fn (): ResultVersionData => $this->discard($actor, $userId, $input, $reason));
    }

    private function discard(ActorData $actor, int $userId, DiscardReopenData $input, string $reason): ResultVersionData
    {
        $version = $this->subjects->version($input->versionId);

        $this->concurrency->ensure($version, $input->expectedVersionNumber, VersionTransition::Discard->allowedFrom());

        $discarded = $this->transition->execute($actor, new TransitionData($version->id, $input->expectedVersionNumber, VersionTransition::Discard, null, $reason));

        $this->restoreLock($actor, $version);
        $this->decisions->record($discarded->id, VerificationDecision::ReopenDiscarded, $userId, VersionState::Reopened, VersionState::Discarded, $reason);

        return $discarded;
    }

    private function restoreLock(ActorData $actor, ResultVersionData $reopened): void
    {
        if ($reopened->reopenedFromId === null) {
            return;
        }

        $source = $this->versions->find($reopened->reopenedFromId);

        if ($source instanceof ResultVersionData && $source->state === VersionState::Locked) {
            $this->eventLock->execute($actor, $source->eventId, true);
        }
    }
}
