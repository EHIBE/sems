<?php

declare(strict_types=1);

namespace App\Features\Directory\Actions;

use App\Features\Directory\Models\Venue;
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
final readonly class DeleteVenueAction
{
    public function __construct(
        private DirectoryAccess $access,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, int $venueId): void
    {
        $this->access->authorizeManagement($actor, AuditSubject::Venue, $venueId);

        try {
            $this->database->transaction(function () use ($actor, $venueId): void {
                $this->delete($actor, $venueId);
            });
        } catch (QueryException $queryException) {
            if (! RecordInUseException::isCausedBy($queryException)) {
                throw $queryException;
            }

            throw RecordInUseException::for('venue', $queryException);
        }
    }

    private function delete(ActorData $actor, int $venueId): void
    {
        $venue = Venue::query()->lockForUpdate()->findOrFail($venueId);
        /** @var array<string, mixed> $before */
        $before = Arr::except($venue->getAttributes(), ['id', 'created_at', 'updated_at']);

        $venue->delete();

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::DirectoryUpdated,
            actor: $actor,
            subject: AuditSubject::Venue,
            subjectId: $venueId,
            before: $before,
        ));
    }
}
