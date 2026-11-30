<?php

declare(strict_types=1);

namespace App\Features\Judging\Actions;

use App\Features\Accounts\Contracts\CredentialVault;
use App\Features\Accounts\DTOs\CredentialKey;
use App\Features\Events\DTOs\EventData;
use App\Features\Judging\DTOs\IssuedPinData;
use App\Features\Judging\Exceptions\InvalidJudgingActionException;
use App\Features\Judging\Models\Judge;
use App\Features\Judging\Models\JudgeAssignment;
use App\Features\Judging\Policies\JudgingAccess;
use App\Features\Judging\Support\JudgedEvents;
use App\Features\Judging\Support\JudgeLockout;
use App\Features\Judging\Support\JudgeSeats;
use App\Features\Judging\Support\JudgeTokens;
use App\Features\Judging\Support\JudgingAuthorizer;
use App\Features\Judging\Support\PinIssuer;
use App\Features\Judging\Support\SetupReader;
use App\Features\Judging\Support\TokenExpiry;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Support\Clock;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(JudgingAccess::MANAGE_SETUP_ABILITY)]
final readonly class ResetJudgePinAction
{
    public function __construct(
        private JudgingAuthorizer $authorizer,
        private JudgedEvents $judgedEvents,
        private SetupReader $setups,
        private JudgeSeats $seats,
        private JudgeTokens $tokens,
        private JudgeLockout $lockout,
        private PinIssuer $pins,
        private TokenExpiry $expiry,
        private AuditRecorder $audit,
        private Clock $clock,
        private ConnectionInterface $database,
        private CredentialVault $vault,
    ) {}

    public function execute(ActorData $actor, int $assignmentId): IssuedPinData
    {
        $this->authorizer->authorize($actor, 'manageSetup', JudgingAccess::MANAGE_SETUP_ABILITY, AuditSubject::JudgeAssignment, $assignmentId);

        $event = $this->judgedEvents->require($this->seats->eventIdOf($this->seats->find($assignmentId)));

        $issued = $this->database->transaction(fn (): IssuedPinData => $this->reset($actor, $event, $assignmentId));

        $this->vault->put(CredentialKey::pin($issued->assignmentId), $actor, $issued->handle.' ('.$issued->eventName.')', $issued->pin);

        return $issued;
    }

    private function reset(ActorData $actor, EventData $event, int $assignmentId): IssuedPinData
    {
        $setup = $this->setups->lockedModel($event->id);
        $assignment = $this->seats->find($assignmentId, lock: true);

        if (! $assignment->isActive()) {
            throw InvalidJudgingActionException::assignmentRemoved();
        }

        $judge = Judge::query()->lockForUpdate()->findOrFail($assignment->judge_id);
        $pin = $this->pins->issue($this->seats->otherActivePinHashes($judge->id, $setup->id));

        $assignment->fill(['pin_hash' => $pin->hash, 'pin_issued_at' => $this->clock->now()]);
        $assignment->save();

        $this->tokens->revokeForEvent($judge->id, $event->id);
        $clearedLockout = $this->lockout->clear($judge);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::JudgePinReset,
            actor: $actor,
            subject: AuditSubject::JudgeAssignment,
            subjectId: $assignment->id,
            editionId: $event->editionId,
            before: $clearedLockout,
            after: ['judge_id' => $judge->id, 'handle' => $judge->handle, 'event_id' => $event->id, 'lockout_cleared' => $clearedLockout !== null],
        ));

        return $this->issued($assignment, $judge, $event, $pin->plain);
    }

    private function issued(JudgeAssignment $assignment, Judge $judge, EventData $event, string $pin): IssuedPinData
    {
        $signInUntil = $this->expiry->forEvent($event->id);

        return new IssuedPinData($assignment->id, $judge->id, $event->id, $event->name, $judge->handle, $judge->name, $judge->affiliation, $pin, $signInUntil, ! $signInUntil->greaterThan($this->clock->now()));
    }
}
