<?php

declare(strict_types=1);

namespace App\Features\Events\Actions;

use App\Features\Events\DTOs\RescheduleSessionData;
use App\Features\Events\DTOs\SaveSessionData;
use App\Features\Events\DTOs\SessionData;
use App\Features\Events\Exceptions\EventValidationException;
use App\Features\Events\Exceptions\InvalidSegmentException;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventEntry;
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

        if ($event->is_pageant) {
            throw InvalidSegmentException::field('event_id', 'A pageant has no sessions of its own. Schedule its segments instead.');
        }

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

        $after = ['event_id' => $event->id, ...EventSnapshot::session($session)];

        if ($input->entryIds !== null) {
            $this->assertEntries($event->id, $input->entryIds);
            $session->entries()->sync($input->entryIds);
            $after['entry_ids'] = $input->entryIds;
        }

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::EventUpdated,
            actor: $actor,
            subject: AuditSubject::EventSession,
            subjectId: $session->id,
            editionId: $event->edition_id,
            after: $after,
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
        $after = EventSnapshot::session($session);

        if ($input->entryIds !== null) {
            $this->assertEntries($event->id, $input->entryIds);
            $before['entry_ids'] = $this->storedEntryIds($session);
            $after['entry_ids'] = $input->entryIds;
        }

        [$changedBefore, $changedAfter] = EventSnapshot::difference($before, $after);

        if ($changedAfter === []) {
            return $session->toData($this->rules->venueName($session->venue_id));
        }

        $session->save();

        if (array_key_exists('entry_ids', $changedAfter)) {
            $session->entries()->sync($input->entryIds ?? []);
        }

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

    /**
     * @param  list<int>  $entryIds
     */
    private function assertEntries(int $eventId, array $entryIds): void
    {
        if (EventEntry::query()->where('event_id', $eventId)->whereKey($entryIds)->count() !== count($entryIds)) {
            throw EventValidationException::field('entry_ids', 'Pick only teams entered in this event.');
        }
    }

    /**
     * @return list<int>
     */
    private function storedEntryIds(EventSession $session): array
    {
        $ids = [];

        foreach ($session->entries()->orderBy('event_entries.id')->get(['event_entries.id']) as $entry) {
            $ids[] = $entry->id;
        }

        return $ids;
    }

    private function movesSchedule(EventSession $session, SaveSessionData $input, CarbonImmutable $startsAt, ?CarbonImmutable $endsAt): bool
    {
        return $session->venue_id !== $input->venueId
            || $session->starts_at->utc()->toIso8601String() !== $startsAt->toIso8601String()
            || $session->ends_at?->utc()->toIso8601String() !== $endsAt?->toIso8601String();
    }
}
