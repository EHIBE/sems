<?php

declare(strict_types=1);

namespace App\Features\Events\Actions;

use App\Features\Events\Contracts\EventResultGuard;
use App\Features\Events\Exceptions\EventHasResultsException;
use App\Features\Events\Exceptions\InvalidSegmentException;
use App\Features\Events\Models\Event;
use App\Features\Events\Support\EventAuthorizer;
use App\Features\Events\Support\EventSnapshot;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility('events.delete')]
final readonly class DeleteEventAction
{
    public function __construct(
        private EventAuthorizer $authorizer,
        private ConnectionInterface $database,
        private AuditRecorder $audit,
        private EventResultGuard $results,
    ) {}

    public function execute(ActorData $actor, int $eventId): void
    {
        $this->authorizer->authorize($actor, 'delete', Event::class, AuditSubject::Event, 'events.delete', $eventId);

        $this->database->transaction(function () use ($actor, $eventId): void {
            $this->delete($actor, $eventId);
        });
    }

    private function delete(ActorData $actor, int $eventId): void
    {
        $event = Event::query()->lockForUpdate()->findOrFail($eventId);

        if ($event->hasApprovedResult() || $this->results->hasResults($event->id)) {
            throw EventHasResultsException::forEvent($event->id);
        }

        if ($event->segments()->exists()) {
            throw InvalidSegmentException::field('event_id', 'This pageant still has segments. Remove its segments first.');
        }

        $before = EventSnapshot::event($event);

        $event->delete();

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::EventUpdated,
            actor: $actor,
            subject: AuditSubject::Event,
            subjectId: $event->id,
            editionId: $event->edition_id,
            before: $before,
            after: ['deleted' => true],
        ));
    }
}
