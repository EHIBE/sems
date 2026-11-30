<?php

declare(strict_types=1);

namespace App\Features\Events\Actions;

use App\Features\Events\Exceptions\InvalidSegmentException;
use App\Features\Events\Models\Event;
use App\Features\Events\Support\EventAuthorizer;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Support\Clock;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility('events.lock.mark')]
final readonly class MarkEventLockedAction
{
    public function __construct(
        private EventAuthorizer $authorizer,
        private ConnectionInterface $database,
        private AuditRecorder $audit,
        private Clock $clock,
    ) {}

    public function execute(ActorData $actor, int $eventId, bool $locked): void
    {
        $this->authorizer->authorize(
            $actor,
            'markLocked',
            Event::class,
            AuditSubject::Event,
            'events.lock.mark',
            $eventId,
        );

        $this->database->transaction(function () use ($actor, $eventId, $locked): void {
            $this->mark($actor, $eventId, $locked);
        });
    }

    private function mark(ActorData $actor, int $eventId, bool $locked): void
    {
        $event = Event::query()->lockForUpdate()->findOrFail($eventId);

        if ($event->isLocked() === $locked) {
            return;
        }

        if ($locked && $event->is_pageant && $event->segments()->whereNull('locked_at')->exists()) {
            throw InvalidSegmentException::field('locked_at', 'Lock every segment before you lock the pageant.');
        }

        $before = $event->locked_at?->utc()->toIso8601String();

        $event->locked_at = $locked ? $this->clock->now() : null;
        $event->save();

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::EventUpdated,
            actor: $actor,
            subject: AuditSubject::Event,
            subjectId: $event->id,
            editionId: $event->edition_id,
            before: ['locked_at' => $before],
            after: ['locked_at' => $event->locked_at?->utc()->toIso8601String()],
        ));
    }
}
