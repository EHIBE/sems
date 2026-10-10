<?php

declare(strict_types=1);

namespace App\Features\Judging\Actions;

use App\Features\Judging\DTOs\AnswerUnlockData;
use App\Features\Judging\DTOs\UnlockRoundData;
use App\Features\Judging\Enums\UnlockRequestStatus;
use App\Features\Judging\Exceptions\ForbiddenException;
use App\Features\Judging\Exceptions\InvalidJudgingActionException;
use App\Features\Judging\Exceptions\NotFoundException;
use App\Features\Judging\Models\UnlockRequest;
use App\Features\Judging\Policies\JudgingAccess;
use App\Features\Judging\Support\JudgedEvents;
use App\Features\Judging\Support\JudgeSeats;
use App\Features\Judging\Support\JudgingAuthorizer;
use App\Features\Judging\Support\ReasonText;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Support\Clock;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(JudgingAccess::ANSWER_REQUEST_ABILITY)]
final readonly class AnswerUnlockRequestAction
{
    public function __construct(
        private JudgingAuthorizer $authorizer,
        private UnlockJudgeRoundAction $unlock,
        private JudgedEvents $judgedEvents,
        private JudgeSeats $seats,
        private AuditRecorder $audit,
        private Clock $clock,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, AnswerUnlockData $input): UnlockRequestStatus
    {
        $this->authorizer->authorize($actor, 'answerRequest', JudgingAccess::ANSWER_REQUEST_ABILITY, AuditSubject::JudgeAssignment);

        $answeredBy = $actor->id ?? throw ForbiddenException::to('answer an unlock request');
        $reason = ReasonText::clean($input->reason);

        /** @var UnlockRequestStatus $status */
        $status = $this->database->transaction(fn (): UnlockRequestStatus => $this->answer($actor, $answeredBy, $reason, $input));

        return $status;
    }

    private function answer(ActorData $actor, int $answeredBy, string $reason, AnswerUnlockData $input): UnlockRequestStatus
    {
        $request = UnlockRequest::query()->lockForUpdate()->find($input->requestId) ?? throw NotFoundException::for('unlock request');

        if (! $request->isPending()) {
            throw InvalidJudgingActionException::requestAlreadyAnswered();
        }

        if ($input->approve) {
            $this->unlock->execute($actor, new UnlockRoundData($request->judge_assignment_id, $request->round_id, $reason));
        }

        $request->status = $input->approve ? UnlockRequestStatus::Approved : UnlockRequestStatus::Declined;
        $request->answered_by = $answeredBy;
        $request->answered_at = $this->clock->now();
        $request->answer_reason = $reason;
        $request->save();

        $event = $this->judgedEvents->require($this->seats->eventIdOf($this->seats->find($request->judge_assignment_id)));

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::JudgeUnlockRequestAnswered,
            actor: $actor,
            subject: AuditSubject::JudgeAssignment,
            subjectId: $request->judge_assignment_id,
            editionId: $event->editionId,
            before: ['status' => UnlockRequestStatus::Pending->value],
            after: ['request_id' => $request->id, 'round_id' => $request->round_id, 'event_id' => $event->id, 'status' => $request->status->value],
            reason: $reason,
        ));

        return $request->status;
    }
}
