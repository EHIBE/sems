<?php

declare(strict_types=1);

namespace App\Features\Events\Actions;

use App\Features\Events\DTOs\RescheduleSessionData;
use App\Features\Events\DTOs\SessionData;
use App\Features\Events\Events\ScheduleChanged;
use App\Features\Events\Exceptions\ForbiddenException;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventSession;
use App\Features\Events\Models\ScheduleChange;
use App\Features\Events\Support\EventAuthorizer;
use App\Features\Events\Support\SessionRules;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility('events.sessions.reschedule')]
final readonly class RescheduleSessionAction
{
    public function __construct(
        private EventAuthorizer $authorizer,
        private SessionRules $rules,
        private ConnectionInterface $database,
        private AuditRecorder $audit,
        private Dispatcher $dispatcher,
    ) {}

    public function execute(ActorData $actor, RescheduleSessionData $input): SessionData
    {
        $this->authorizer->authorize(
            $actor,
            'update',
            EventSession::class,
            AuditSubject::EventSession,
            'events.sessions.reschedule',
            $input->sessionId,
        );

        $changedBy = $actor->id ?? throw new ForbiddenException;

        $startsAt = $input->startsAt->utc();
        $endsAt = $input->endsAt?->utc();

        $this->rules->assertSchedule($input->venueId, $startsAt, $endsAt);

        return $this->database->transaction(
            fn (): SessionData => $this->reschedule($actor, $changedBy, $input, $startsAt, $endsAt),
        );
    }

    private function reschedule(
        ActorData $actor,
        int $changedBy,
        RescheduleSessionData $input,
        CarbonImmutable $startsAt,
        ?CarbonImmutable $endsAt,
    ): SessionData {
        $session = EventSession::query()->lockForUpdate()->findOrFail($input->sessionId);
        $event = Event::query()->findOrFail($session->event_id);

        $before = $this->placement($session->venue_id, $session->starts_at->utc()->toIso8601String(), $session->ends_at?->utc()->toIso8601String());
        $after = $this->placement($input->venueId, $startsAt->toIso8601String(), $endsAt?->toIso8601String());

        if ($this->isSamePlacement($before, $after)) {
            return $session->toData($this->rules->venueName($session->venue_id));
        }

        $session->venue_id = $input->venueId;
        $session->starts_at = $startsAt;
        $session->ends_at = $endsAt;
        $session->save();

        ScheduleChange::query()->create([
            'event_session_id' => $session->id,
            'changed_by' => $changedBy,
            'before' => $before,
            'after' => $after,
        ]);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::EventRescheduled,
            actor: $actor,
            subject: AuditSubject::EventSession,
            subjectId: $session->id,
            editionId: $event->edition_id,
            before: $before,
            after: $after,
            reason: $input->reason,
        ));

        $this->dispatcher->dispatch(new ScheduleChanged(
            editionId: $event->edition_id,
            eventId: $event->id,
            sessionId: $session->id,
            changedByUserId: $changedBy,
            before: $before,
            after: $after,
        ));

        return $session->toData($this->rules->venueName($session->venue_id));
    }

    /**
     * @return array<string, mixed>
     */
    private function placement(?int $venueId, string $startsAt, ?string $endsAt): array
    {
        return [
            'venue_id' => $venueId,
            'venue' => $this->rules->venueName($venueId),
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
        ];
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    private function isSamePlacement(array $before, array $after): bool
    {
        return $before['venue_id'] === $after['venue_id']
            && $before['starts_at'] === $after['starts_at']
            && $before['ends_at'] === $after['ends_at'];
    }
}
