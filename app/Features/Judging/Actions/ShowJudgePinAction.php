<?php

declare(strict_types=1);

namespace App\Features\Judging\Actions;

use App\Features\Accounts\Contracts\CredentialVault;
use App\Features\Accounts\DTOs\CredentialKey;
use App\Features\Accounts\DTOs\VaultedCredentialData;
use App\Features\Judging\DTOs\IssuedPinData;
use App\Features\Judging\DTOs\ShownPinData;
use App\Features\Judging\Exceptions\ForbiddenException;
use App\Features\Judging\Models\Judge;
use App\Features\Judging\Policies\JudgingAccess;
use App\Features\Judging\Support\JudgedEvents;
use App\Features\Judging\Support\JudgeSeats;
use App\Features\Judging\Support\JudgingAuthorizer;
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
final readonly class ShowJudgePinAction
{
    public function __construct(
        private JudgingAuthorizer $authorizer,
        private CredentialVault $vault,
        private JudgeSeats $seats,
        private JudgedEvents $judgedEvents,
        private TokenExpiry $expiry,
        private AuditRecorder $audit,
        private Clock $clock,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, int $assignmentId, string $panelId): ?ShownPinData
    {
        $this->authorizer->authorize($actor, 'manageSetup', JudgingAccess::MANAGE_SETUP_ABILITY, AuditSubject::JudgeAssignment, $assignmentId);

        if ($actor->impersonatorId !== null) {
            $this->refuse($actor, $assignmentId);
        }

        $credential = $this->vault->read(CredentialKey::pin($assignmentId));

        if (! $credential instanceof VaultedCredentialData) {
            return null;
        }

        if (! $credential->opensFor($actor, $panelId)) {
            $this->refuse($actor, $assignmentId);
        }

        $assignment = $this->seats->find($assignmentId);

        if (! $assignment->isActive()) {
            return null;
        }

        $event = $this->judgedEvents->require($this->seats->eventIdOf($assignment));
        $judge = Judge::query()->findOrFail($assignment->judge_id);

        $this->database->transaction(function () use ($actor, $assignmentId, $event, $judge, $credential): void {
            $this->audit->execute(new AuditEntryData(
                action: AuditAction::CredentialViewed,
                actor: $actor,
                subject: AuditSubject::JudgeAssignment,
                subjectId: $assignmentId,
                editionId: $event->editionId,
                after: ['kind' => CredentialKey::PIN, 'judge_id' => $judge->id, 'handle' => $judge->handle, 'event_id' => $event->id, 'issued_at' => $credential->issuedAt->toIso8601String()],
            ));
        });

        $signInUntil = $this->expiry->forEvent($event->id);
        $issued = new IssuedPinData($assignmentId, $judge->id, $event->id, $event->name, $judge->handle, $judge->name, $judge->affiliation, $credential->value, $signInUntil, ! $signInUntil->greaterThan($this->clock->now()));

        return new ShownPinData($issued, $credential->expiresAt);
    }

    private function refuse(ActorData $actor, int $assignmentId): never
    {
        $this->authorizer->deny($actor, JudgingAccess::MANAGE_SETUP_ABILITY, AuditSubject::JudgeAssignment, $assignmentId, null);

        throw ForbiddenException::to('see this PIN');
    }
}
