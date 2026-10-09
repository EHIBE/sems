<?php

declare(strict_types=1);

namespace App\Features\Events\Actions;

use App\Features\Events\DTOs\RescheduleSessionData;
use App\Features\Events\DTOs\SaveSessionData;
use App\Features\Events\DTOs\SessionData;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventSession;
use App\Features\Events\Support\EventAuthorizer;
use App\Features\Events\Support\EventSnapshot;
use App\Features\Events\Support\SessionRules;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility('events.sessions.save')]
final readonly class SaveSessionAction
{
    public function __construct(
        private EventAuthorizer $authorizer,
        private SessionRules $rules,
        private ConnectionInterface $database,
        private AuditRecorder $audit,
        private RescheduleSessionAction $reschedule,
    ) {}

    public function execute(ActorData $actor, SaveSessionData $input): SessionData
    {
        $this->authorizer->authorize(
            $actor,
            $input->id === null ? 'create' : 'update',
            EventSession::class,
            AuditSubject::EventSession,
            'events.sessions.save',
            $input->id,
        );

        $startsAt = $input->startsAt->utc();
        $endsAt = $input->endsAt?->utc();

        $this->rules->assertSchedule($input->venueId, $startsAt, $endsAt);

        $label = $this->rules->normalizedLabel($input->label);
        $dayNumber = $this->rules->normalizedDayNumber($input->dayNumber);

        return $this->database->transaction(
            fn (): SessionData => $input->id === null
                ? $this->create($actor, $input, $startsAt, $endsAt, $label, $dayNumber)
                : $this->update($actor, $input, $startsAt, $endsAt, $label, $dayNumber),
        );
    }

    private function create(
        ActorData $actor,
        SaveSessionData $input,
        CarbonImmutable $startsAt,
        ?CarbonImmutable $endsAt,
        ?string $label,
        ?string $dayNumber,
    ): SessionData {
        $event = Event::query()->findOrFail($input->eventId);

        $session = new EventSession;
        $session->fill([
            'event_id' => $event->id,
            'venue_id' => $input->venueId,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'label' => $label,
            'day_number' => $dayNumber,
        ]);
        $session->save();

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::EventUpdated,
            actor: $actor,
            subject: AuditSubject::EventSession,
            subjectId: $session->id,
            editionId: $event->edition_id,
            after: ['event_id' => $event->id, ...EventSnapshot::session($session)],
        ));

        return $session->toData($this->rules->venueName($session->venue_id));
    }

    private function update(
        ActorData $actor,
        SaveSessionData $input,
        CarbonImmutable $startsAt,
        ?CarbonImmutable $endsAt,
        ?string $label,
        ?string $dayNumber,
    ): SessionData {
        $event = Event::query()->findOrFail($input->eventId);
        $session = EventSession::query()
            ->where('event_id', $event->id)
            ->lockForUpdate()
            ->findOrFail($input->id);

        if ($this->movesSchedule($session, $input, $startsAt, $endsAt)) {
            $this->reschedule->execute($actor, new RescheduleSessionData($session->id, $input->venueId, $startsAt, $endsAt));
            $session = EventSession::query()->lockForUpdate()->findOrFail($session->id);
        }

        $before = EventSnapshot::session($session);

        $session->fill(['label' => $label, 'day_number' => $dayNumber]);

        [$changedBefore, $changedAfter] = EventSnapshot::difference($before, EventSnapshot::session($session));

        if ($changedAfter === []) {
            return $session->toData($this->rules->venueName($session->venue_id));
        }

        $session->save();

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::EventUpdated,
            actor: $actor,
            subject: AuditSubject::EventSession,
            subjectId: $session->id,
            editionId: $event->edition_id,
            before: $changedBefore,
            after: $changedAfter,
        ));

        return $session->toData($this->rules->venueName($session->venue_id));
    }

    private function movesSchedule(EventSession $session, SaveSessionData $input, CarbonImmutable $startsAt, ?CarbonImmutable $endsAt): bool
    {
        return $session->venue_id !== $input->venueId
            || $session->starts_at->utc()->toIso8601String() !== $startsAt->toIso8601String()
            || $session->ends_at?->utc()->toIso8601String() !== $endsAt?->toIso8601String();
    }
}
