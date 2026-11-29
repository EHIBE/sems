<?php

declare(strict_types=1);

namespace App\Features\Scoring\Actions;

use App\Features\Scoring\Exceptions\InvalidBracketException;
use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Policies\RoundAccess;
use App\Features\Scoring\Support\CurrentEditionGuard;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Core\Problems\RecordInUseException;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;

#[RequiresAbility(RoundAccess::DELETE_ABILITY)]
final readonly class DeleteRoundAction
{
    public function __construct(
        private RoundAccess $access,
        private CurrentEditionGuard $currentEdition,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, int $roundId): void
    {
        $this->access->authorizeDeletion($actor, $roundId);

        try {
            $this->database->transaction(function () use ($actor, $roundId): void {
                $this->delete($actor, $roundId);
            });
        } catch (QueryException $queryException) {
            if (! RecordInUseException::isCausedBy($queryException)) {
                throw $queryException;
            }

            throw RecordInUseException::for('round', $queryException);
        }
    }

    private function delete(ActorData $actor, int $roundId): void
    {
        $round = Round::query()->lockForUpdate()->findOrFail($roundId);

        if ($round->bracket !== null) {
            throw InvalidBracketException::structureLocked($round->id);
        }

        $event = $this->currentEdition->currentEvent($round->event_id);
        $before = $round->auditValues();

        $round->delete();

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::RoundUpdated,
            actor: $actor,
            subject: AuditSubject::Round,
            subjectId: $roundId,
            editionId: $event->editionId,
            before: $before,
        ));
    }
}
