<?php

declare(strict_types=1);

namespace App\Features\Judging\Actions;

use App\Features\Accounts\Contracts\CredentialVault;
use App\Features\Accounts\DTOs\CredentialKey;
use App\Features\Events\DTOs\EventData;
use App\Features\Judging\Exceptions\InvalidJudgingActionException;
use App\Features\Judging\Models\Judge;
use App\Features\Judging\Policies\JudgingAccess;
use App\Features\Judging\Support\JudgedEvents;
use App\Features\Judging\Support\JudgeSeats;
use App\Features\Judging\Support\JudgeTokens;
use App\Features\Judging\Support\JudgingAuthorizer;
use App\Features\Judging\Support\ScoreStore;
use App\Features\Judging\Support\SetupReader;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\Enums\RoundKind;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(JudgingAccess::MANAGE_SETUP_ABILITY)]
final readonly class RemoveJudgeAssignmentAction
{
    public function __construct(
        private JudgingAuthorizer $authorizer,
        private JudgedEvents $judgedEvents,
        private SetupReader $setups,
        private JudgeSeats $seats,
        private JudgeTokens $tokens,
        private ScoreStore $scores,
        private RoundCatalog $rounds,
        private AuditRecorder $audit,
        private Clock $clock,
        private ConnectionInterface $database,
        private CredentialVault $vault,
    ) {}

    /**
     * @return CarbonImmutable When the assignment was removed
     */
    public function execute(ActorData $actor, int $assignmentId): CarbonImmutable
    {
        $this->authorizer->authorize($actor, 'manageSetup', JudgingAccess::MANAGE_SETUP_ABILITY, AuditSubject::JudgeAssignment, $assignmentId);

        $event = $this->judgedEvents->require($this->seats->eventIdOf($this->seats->find($assignmentId)));

        /** @var CarbonImmutable $removedAt */
        $removedAt = $this->database->transaction(fn (): CarbonImmutable => $this->remove($actor, $event, $assignmentId));

        $this->vault->forget(CredentialKey::pin($assignmentId));

        return $removedAt;
    }

    private function remove(ActorData $actor, EventData $event, int $assignmentId): CarbonImmutable
    {
        $this->setups->lockedModel($event->id);
        $assignment = $this->seats->find($assignmentId, lock: true);

        if (! $assignment->isActive()) {
            throw InvalidJudgingActionException::assignmentRemoved();
        }

        if ($this->scores->existForRounds($this->judgedRoundIds($event->id))) {
            throw InvalidJudgingActionException::roundAlreadyOpen();
        }

        $judge = Judge::query()->findOrFail($assignment->judge_id);

        $removedAt = $this->clock->now();

        $assignment->fill(['removed_at' => $removedAt]);
        $assignment->save();

        $this->tokens->revokeForEvent($judge->id, $event->id);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::JudgeAssignmentRemoved,
            actor: $actor,
            subject: AuditSubject::JudgeAssignment,
            subjectId: $assignment->id,
            editionId: $event->editionId,
            before: ['active' => true],
            after: ['active' => false, 'judge_id' => $judge->id, 'handle' => $judge->handle, 'event_id' => $event->id],
        ));

        return $removedAt;
    }

    /**
     * @return list<int>
     */
    private function judgedRoundIds(int $eventId): array
    {
        return array_values(array_map(
            static fn (RoundData $round): int => $round->id,
            array_filter($this->rounds->forEvent($eventId), static fn (RoundData $round): bool => $round->kind === RoundKind::Judged),
        ));
    }
}
