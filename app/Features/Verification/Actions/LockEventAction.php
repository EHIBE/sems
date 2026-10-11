<?php

declare(strict_types=1);

namespace App\Features\Verification\Actions;

use App\Features\Events\Actions\MarkEventLockedAction;
use App\Features\Submissions\Actions\TransitionResultVersionAction;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\DTOs\TransitionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Enums\VersionTransition;
use App\Features\Verification\DTOs\LockPlanData;
use App\Features\Verification\Enums\VerificationDecision;
use App\Features\Verification\Events\ResultLocked;
use App\Features\Verification\Exceptions\LockBlockedException;
use App\Features\Verification\Policies\VerificationAbilities;
use App\Features\Verification\Support\DecisionRecorder;
use App\Features\Verification\Support\LockReadiness;
use App\Features\Verification\Support\Subjects;
use App\Features\Verification\Support\VerificationAuthorizer;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(VerificationAbilities::LOCK)]
final readonly class LockEventAction
{
    public function __construct(
        private VerificationAuthorizer $authorizer,
        private Subjects $subjects,
        private LockReadiness $readiness,
        private TransitionResultVersionAction $transition,
        private MarkEventLockedAction $eventLock,
        private DecisionRecorder $decisions,
        private Dispatcher $dispatcher,
        private ConnectionInterface $database,
    ) {}

    /**
     * @return list<ResultVersionData> The versions this call moved to Locked, the final ranking first
     */
    public function execute(ActorData $actor, int $eventId): array
    {
        $userId = $this->authorizer->authorize($actor, 'lock', VerificationAbilities::LOCK, AuditSubject::Event, $eventId);

        /** @var list<ResultVersionData> $locked */
        $locked = $this->database->transaction(fn (): array => $this->lock($actor, $userId, $eventId));

        return $locked;
    }

    /**
     * @return list<ResultVersionData>
     */
    private function lock(ActorData $actor, int $userId, int $eventId): array
    {
        $event = $this->subjects->event($eventId);
        $plan = $this->readiness->plan($event);
        $finalRanking = $this->finalRankingOf($plan);

        $approved = array_values(array_filter($plan->official, static fn (ResultVersionData $version): bool => $version->state === VersionState::Approved));

        if ($approved === [] && $event->isLocked()) {
            throw LockBlockedException::nothingToLock();
        }

        $locked = [];

        foreach ($approved as $version) {
            $locked[] = $this->transition->execute($actor, new TransitionData($version->id, $version->versionNumber, VersionTransition::Lock));
            $this->decisions->record($version->id, VerificationDecision::Locked, $userId, VersionState::Approved, VersionState::Locked);
        }

        $this->eventLock->execute($actor, $event->id, true);

        $this->dispatcher->dispatch(new ResultLocked(
            editionId: $event->editionId,
            eventId: $event->id,
            versionId: $finalRanking->id,
            lockedByUserId: $userId,
        ));

        return $locked;
    }

    private function finalRankingOf(LockPlanData $plan): ResultVersionData
    {
        if ($plan->blocking === [] && $plan->finalRanking instanceof ResultVersionData) {
            return $plan->finalRanking;
        }

        throw LockBlockedException::scopesNotReady($plan->blocking);
    }
}
