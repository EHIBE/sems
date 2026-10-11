<?php

declare(strict_types=1);

namespace App\Features\Scoring\Actions;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Scoring\Exceptions\InvalidRoundException;
use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Policies\RoundAccess;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Core\Problems\RecordInUseException;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;

#[RequiresAbility(RoundAccess::OFFICIAL_VERSION_ABILITY)]
final readonly class SetOfficialRoundVersionAction
{
    public function __construct(
        private RoundAccess $access,
        private EventCatalog $events,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, int $roundId, ?int $versionId): void
    {
        $this->access->authorizeOfficialVersion($actor, $roundId);

        try {
            $this->database->transaction(function () use ($actor, $roundId, $versionId): void {
                $this->point($actor, $roundId, $versionId);
            });
        } catch (QueryException $queryException) {
            if ($versionId === null || ! RecordInUseException::isCausedBy($queryException)) {
                throw $queryException;
            }

            throw InvalidRoundException::unknownVersion($versionId, $queryException);
        }
    }

    private function point(ActorData $actor, int $roundId, ?int $versionId): void
    {
        $round = Round::query()->lockForUpdate()->findOrFail($roundId);
        $previous = $round->official_version_id;

        if ($previous === $versionId) {
            return;
        }

        $round->official_version_id = $versionId;
        $round->save();

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::RoundUpdated,
            actor: $actor,
            subject: AuditSubject::Round,
            subjectId: $roundId,
            editionId: $this->events->find($round->event_id)?->editionId,
            before: ['official_version_id' => $previous],
            after: ['official_version_id' => $versionId],
        ));
    }
}
