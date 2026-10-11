<?php

declare(strict_types=1);

namespace App\Features\Events\Actions;

use App\Features\Events\Exceptions\EventHasResultsException;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventSession;
use App\Features\Events\Support\EventAuthorizer;
use App\Features\Events\Support\EventSnapshot;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility('events.sessions.delete')]
final readonly class DeleteSessionAction
{
    public function __construct(
        private EventAuthorizer $authorizer,
        private ConnectionInterface $database,
        private AuditRecorder $audit,
    ) {}

    public function execute(ActorData $actor, int $sessionId): void
    {
        $this->authorizer->authorize(
            $actor,
            'delete',
            EventSession::class,
            AuditSubject::EventSession,
            'events.sessions.delete',
            $sessionId,
        );

        $this->database->transaction(function () use ($actor, $sessionId): void {
            $this->delete($actor, $sessionId);
        });
    }

    private function delete(ActorData $actor, int $sessionId): void
    {
        $session = EventSession::query()->lockForUpdate()->findOrFail($sessionId);
        $event = Event::query()->findOrFail($session->event_id);

        if ($event->hasApprovedResult()) {
            throw EventHasResultsException::forSession($event->id);
        }

        $before = ['event_id' => $event->id, ...EventSnapshot::session($session)];

        $session->delete();

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::EventUpdated,
            actor: $actor,
            subject: AuditSubject::EventSession,
            subjectId: $session->id,
            editionId: $event->edition_id,
            before: $before,
            after: ['deleted' => true],
        ));
    }
}
