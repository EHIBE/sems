<?php

declare(strict_types=1);

namespace App\Features\Directory\Actions;

use App\Features\Directory\Models\Team;
use App\Features\Directory\Policies\DirectoryAccess;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Core\Problems\RecordInUseException;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;

#[RequiresAbility(DirectoryAccess::MANAGE_ABILITY)]
final readonly class DeleteTeamAction
{
    public function __construct(
        private DirectoryAccess $access,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, int $teamId): void
    {
        $this->access->authorizeManagement($actor, AuditSubject::Team, $teamId);

        try {
            $this->database->transaction(function () use ($actor, $teamId): void {
                $this->delete($actor, $teamId);
            });
        } catch (QueryException $queryException) {
            if (! RecordInUseException::isCausedBy($queryException)) {
                throw $queryException;
            }

            throw RecordInUseException::for('team', $queryException);
        }
    }

    private function delete(ActorData $actor, int $teamId): void
    {
        $team = Team::query()->lockForUpdate()->findOrFail($teamId);
        /** @var array<string, mixed> $before */
        $before = Arr::except($team->getAttributes(), ['id', 'created_at', 'updated_at', 'deleted_at']);

        $team->forceDelete();

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::DirectoryUpdated,
            actor: $actor,
            subject: AuditSubject::Team,
            subjectId: $teamId,
            before: $before,
        ));
    }
}
