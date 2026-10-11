<?php

declare(strict_types=1);

namespace App\Features\Judging\Actions;

use App\Features\Events\DTOs\EventData;
use App\Features\Judging\DTOs\RequestUnlockData;
use App\Features\Judging\Enums\UnlockRequestStatus;
use App\Features\Judging\Exceptions\ForbiddenException;
use App\Features\Judging\Exceptions\InvalidJudgingActionException;
use App\Features\Judging\Models\JudgeRoundLock;
use App\Features\Judging\Models\UnlockRequest;
use App\Features\Judging\Policies\JudgingAccess;
use App\Features\Judging\Support\JudgedEvents;
use App\Features\Judging\Support\JudgeRoundGuard;
use App\Features\Judging\Support\JudgeSeats;
use App\Features\Judging\Support\JudgingAuthorizer;
use App\Features\Judging\Support\LockLedger;
use App\Features\Judging\Support\ReasonText;
use App\Features\Judging\Support\SetupReader;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Support\Clock;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(JudgingAccess::REQUEST_UNLOCK_ABILITY)]
final readonly class RequestUnlockAction
{
    public function __construct(
        private JudgingAuthorizer $authorizer,
        private JudgedEvents $judgedEvents,
        private JudgeRoundGuard $roundGuard,
        private SetupReader $setups,
        private JudgeSeats $seats,
        private LockLedger $ledger,
        private AuditRecorder $audit,
        private Clock $clock,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, RequestUnlockData $input): int
    {
        $this->authorizer->authorize($actor, 'requestUnlock', JudgingAccess::REQUEST_UNLOCK_ABILITY, AuditSubject::JudgeAssignment, $input->assignmentId);

        $requestedBy = $actor->id ?? throw ForbiddenException::to('request an unlock');
        $reason = ReasonText::clean($input->reason);
        $event = $this->judgedEvents->require($this->seats->eventIdOf($this->seats->find($input->assignmentId)));
        $roundId = $this->roundGuard->judgedRoundOfEvent($input->roundId, $event->id)->id;

        /** @var int $requestId */
        $requestId = $this->database->transaction(fn (): int => $this->file($actor, $requestedBy, $reason, $event, $roundId, $input->assignmentId));

        return $requestId;
    }

    private function file(ActorData $actor, int $requestedBy, string $reason, EventData $event, int $roundId, int $assignmentId): int
    {
        $this->setups->lockedModel($event->id);
        $assignment = $this->seats->find($assignmentId, lock: true);

        if (! $assignment->isActive()) {
            throw InvalidJudgingActionException::assignmentRemoved();
        }

        $lock = $this->ledger->latest($assignment->id, $roundId);

        if (! $lock instanceof JudgeRoundLock || ! $lock->isLocked()) {
            throw InvalidJudgingActionException::notLocked();
        }

        $isPending = UnlockRequest::query()
            ->where('judge_assignment_id', $assignment->id)
            ->where('round_id', $roundId)
            ->where('status', UnlockRequestStatus::Pending->value)
            ->exists();

        if ($isPending) {
            throw InvalidJudgingActionException::requestAlreadyPending();
        }

        $request = new UnlockRequest;
        $request->fill([
            'judge_assignment_id' => $assignment->id,
            'round_id' => $roundId,
            'requested_by' => $requestedBy,
            'reason' => $reason,
            'status' => UnlockRequestStatus::Pending,
        ]);
        $request->created_at = $this->clock->now();
        $request->save();

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::JudgeUnlockRequested,
            actor: $actor,
            subject: AuditSubject::JudgeAssignment,
            subjectId: $assignment->id,
            editionId: $event->editionId,
            after: ['request_id' => $request->id, 'round_id' => $roundId, 'event_id' => $event->id],
            reason: $reason,
        ));

        return $request->id;
    }
}
