<?php

declare(strict_types=1);

namespace App\Features\Judging\Actions;

use App\Features\Events\DTOs\EventData;
use App\Features\Judging\DTOs\UnlockRoundData;
use App\Features\Judging\Events\JudgeUnlocked;
use App\Features\Judging\Exceptions\ForbiddenException;
use App\Features\Judging\Exceptions\InvalidJudgingActionException;
use App\Features\Judging\Models\JudgeAssignment;
use App\Features\Judging\Models\JudgeRoundLock;
use App\Features\Judging\Policies\JudgingAccess;
use App\Features\Judging\Support\JudgedEvents;
use App\Features\Judging\Support\JudgeRoundGuard;
use App\Features\Judging\Support\JudgeSeats;
use App\Features\Judging\Support\JudgingAuthorizer;
use App\Features\Judging\Support\LockLedger;
use App\Features\Judging\Support\OfficialResultGuard;
use App\Features\Judging\Support\ReasonText;
use App\Features\Judging\Support\ScoreStore;
use App\Features\Judging\Support\SetupReader;
use App\Features\Scoring\DTOs\RoundData;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Support\Clock;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(JudgingAccess::UNLOCK_ABILITY)]
final readonly class UnlockJudgeRoundAction
{
    public function __construct(
        private JudgingAuthorizer $authorizer,
        private JudgedEvents $judgedEvents,
        private JudgeRoundGuard $roundGuard,
        private SetupReader $setups,
        private JudgeSeats $seats,
        private LockLedger $ledger,
        private ScoreStore $scores,
        private OfficialResultGuard $officialResults,
        private AuditRecorder $audit,
        private Dispatcher $dispatcher,
        private Clock $clock,
        private ConnectionInterface $database,
    ) {}

    /**
     * @return int The revision the judge edits next
     */
    public function execute(ActorData $actor, UnlockRoundData $input): int
    {
        $this->authorizer->authorize($actor, 'unlock', JudgingAccess::UNLOCK_ABILITY, AuditSubject::JudgeAssignment, $input->assignmentId);

        $unlockedBy = $actor->id ?? throw ForbiddenException::to('unlock a judge');
        $reason = ReasonText::clean($input->reason);
        $event = $this->judgedEvents->require($this->seats->eventIdOf($this->seats->find($input->assignmentId)));
        $round = $this->roundGuard->judgedRoundOfEvent($input->roundId, $event->id);

        /** @var int $revision */
        $revision = $this->database->transaction(fn (): int => $this->unlock($actor, $unlockedBy, $reason, $event, $round, $input->assignmentId));

        return $revision;
    }

    private function unlock(ActorData $actor, int $unlockedBy, string $reason, EventData $event, RoundData $round, int $assignmentId): int
    {
        $this->setups->lockedModel($event->id);
        $assignment = $this->seats->find($assignmentId, lock: true);

        if (! $assignment->isActive()) {
            throw InvalidJudgingActionException::assignmentRemoved();
        }

        $lock = $this->ledger->latest($assignment->id, $round->id);

        if (! $lock instanceof JudgeRoundLock || ! $lock->isLocked()) {
            throw InvalidJudgingActionException::notLocked();
        }

        $this->officialResults->assertNotOfficial($event, $round);

        $lock->unlocked_at = $this->clock->now();
        $lock->unlocked_by = $unlockedBy;
        $lock->unlock_reason = $reason;
        $lock->save();

        $copied = $this->scores->copyRevision($assignment->id, $round->id, $lock->revision, $lock->revision + 1);

        $this->record($actor, $event, $round, $assignment, $lock, $reason, $copied);

        $this->dispatcher->dispatch(new JudgeUnlocked($event->editionId, $event->id, $round->id, $assignment->id, $unlockedBy, $reason));

        return $lock->revision + 1;
    }

    private function record(ActorData $actor, EventData $event, RoundData $round, JudgeAssignment $assignment, JudgeRoundLock $lock, string $reason, int $copied): void
    {
        $this->audit->execute(new AuditEntryData(
            action: AuditAction::JudgeUnlocked,
            actor: $actor,
            subject: AuditSubject::JudgeAssignment,
            subjectId: $assignment->id,
            editionId: $event->editionId,
            before: ['round_id' => $round->id, 'revision' => $lock->revision, 'locked' => true],
            after: ['round_id' => $round->id, 'revision' => $lock->revision, 'locked' => false, 'next_revision' => $lock->revision + 1, 'scores_copied' => $copied],
            reason: $reason,
        ));
    }
}
