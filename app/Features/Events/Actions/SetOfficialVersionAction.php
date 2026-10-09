<?php

declare(strict_types=1);

namespace App\Features\Events\Actions;

use App\Features\Events\Models\Event;
use App\Features\Events\Support\EventAuthorizer;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility('events.official_version.set')]
final readonly class SetOfficialVersionAction
{
    public function __construct(
        private EventAuthorizer $authorizer,
        private ConnectionInterface $database,
        private AuditRecorder $audit,
    ) {}

    public function execute(ActorData $actor, int $eventId, ?int $versionId): void
    {
        $this->authorizer->authorize(
            $actor,
            'setOfficialVersion',
            Event::class,
            AuditSubject::Event,
            'events.official_version.set',
            $eventId,
        );

        $this->database->transaction(function () use ($actor, $eventId, $versionId): void {
            $this->point($actor, $eventId, $versionId);
        });
    }

    private function point(ActorData $actor, int $eventId, ?int $versionId): void
    {
        $event = Event::query()->lockForUpdate()->findOrFail($eventId);

        if ($event->official_version_id === $versionId) {
            return;
        }

        $before = $event->official_version_id;

        $event->official_version_id = $versionId;
        $event->save();

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::EventUpdated,
            actor: $actor,
            subject: AuditSubject::Event,
            subjectId: $event->id,
            editionId: $event->edition_id,
            before: ['official_version_id' => $before],
            after: ['official_version_id' => $versionId],
        ));
    }
}
