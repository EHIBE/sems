<?php

declare(strict_types=1);

use App\Features\Events\Actions\SaveSessionAction;
use App\Features\Events\DTOs\SaveSessionData;
use App\Features\Events\Events\ScheduleChanged;
use App\Features\Events\Exceptions\EventValidationException;
use App\Features\Events\Exceptions\ForbiddenException;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Models\EventSession;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use Database\Factories\TeamFactory;
use Database\Factories\VenueFactory;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Event as EventFacade;
use Tests\Support\Thrown;

use function Pest\Laravel\assertDatabaseCount;

/**
 * @param  list<int>|null  $entryIds
 */
function sessionInput(int $eventId, ?int $id = null, ?int $venueId = null, string $startsAt = '2026-12-14 01:00:00', ?string $endsAt = null, ?string $label = null, ?string $day = null, ?array $entryIds = null): SaveSessionData
{
    return new SaveSessionData(
        id: $id,
        eventId: $eventId,
        venueId: $venueId,
        startsAt: CarbonImmutable::parse($startsAt, 'UTC'),
        endsAt: $endsAt === null ? null : CarbonImmutable::parse($endsAt, 'UTC'),
        label: $label,
        dayNumber: $day,
        entryIds: $entryIds,
    );
}

it('adds a session to an event and audits it without announcing a schedule change', function (): void {
    $actor = Support::actor(Role::Organizer);
    $event = Event::factory()->create();
    $venue = VenueFactory::new()->createOne(['name' => 'Auditorium']);
    $announced = [];
    EventFacade::listen(ScheduleChanged::class, function (ScheduleChanged $changed) use (&$announced): void {
        $announced[] = $changed;
    });

    $saved = app(SaveSessionAction::class)->execute($actor, sessionInput($event->id, venueId: $venue->id, endsAt: '2026-12-14 03:00:00', label: ' Round 1 ', day: '1'));

    expect($saved->eventId)->toBe($event->id)
        ->and($saved->venueName)->toBe('Auditorium')
        ->and($saved->label)->toBe('Round 1')
        ->and($saved->dayNumber)->toBe('1.0')
        ->and($saved->startsAt->utc()->format('Y-m-d H:i'))->toBe('2026-12-14 01:00')
        ->and($saved->endsAt?->utc()->format('H:i'))->toBe('03:00');

    $audit = Support::audit();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('event.updated')
        ->and($audit[0]['subject_type'])->toBe('event_session')
        ->and($audit[0]['subject_id'])->toBe($saved->id)
        ->and($audit[0]['edition_id'])->toBe($event->edition_id)
        ->and($audit[0]['after'])->toMatchArray(['event_id' => $event->id, 'venue_id' => $venue->id, 'label' => 'Round 1', 'day_number' => '1.0']);
    assertDatabaseCount('schedule_changes', 0);
    expect($announced)->toBe([]);
});

it('accepts a session without a venue or an end time', function (): void {
    $event = Event::factory()->create();

    $saved = app(SaveSessionAction::class)->execute(Support::actor(Role::Organizer), sessionInput($event->id));

    expect($saved->venueId)->toBeNull()
        ->and($saved->venueName)->toBeNull()
        ->and($saved->endsAt)->toBeNull()
        ->and($saved->dayNumber)->toBeNull();
});

it('keeps a half day number', function (): void {
    $event = Event::factory()->create();

    $saved = app(SaveSessionAction::class)->execute(Support::actor(Role::Organizer), sessionInput($event->id, day: '0.5'));

    expect($saved->dayNumber)->toBe('0.5');
});

it('changes only the label and the day without a schedule change', function (): void {
    $actor = Support::actor(Role::Organizer);
    $session = EventSession::factory()->startingAt('2026-12-14 01:00:00')->create();

    $saved = app(SaveSessionAction::class)->execute($actor, sessionInput($session->event_id, $session->id, label: 'Semi-finals', day: '2'));

    expect($saved->label)->toBe('Semi-finals')
        ->and($saved->dayNumber)->toBe('2.0');
    assertDatabaseCount('schedule_changes', 0);

    $audit = Support::audit();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('event.updated')
        ->and($audit[0]['before'])->toBe(['label' => null, 'day_number' => null])
        ->and($audit[0]['after'])->toBe(['label' => 'Semi-finals', 'day_number' => '2.0']);
});

it('treats a changed venue or time as a reschedule with a change log and an announcement', function (): void {
    $actor = Support::actor(Role::Organizer);
    $session = EventSession::factory()->startingAt('2026-12-14 01:00:00')->create();
    $venue = VenueFactory::new()->createOne(['name' => 'Open Field']);
    $announced = [];
    EventFacade::listen(ScheduleChanged::class, function (ScheduleChanged $changed) use (&$announced): void {
        $announced[] = $changed;
    });

    $saved = app(SaveSessionAction::class)->execute($actor, sessionInput($session->event_id, $session->id, $venue->id, '2026-12-14 02:00:00', label: 'Round 2'));

    expect($saved->venueName)->toBe('Open Field')
        ->and($saved->startsAt->utc()->format('H:i'))->toBe('02:00')
        ->and($saved->label)->toBe('Round 2');
    assertDatabaseCount('schedule_changes', 1);
    expect($announced)->toHaveCount(1);

    $actions = array_map(fn (array $row): string => $row['action'], Support::audit());

    expect($actions)->toBe(['event.rescheduled', 'event.updated']);
});

it('writes nothing when the input equals the stored session', function (): void {
    $session = EventSession::factory()->startingAt('2026-12-14 01:00:00')->create();

    app(SaveSessionAction::class)->execute(Support::actor(Role::Organizer), sessionInput($session->event_id, $session->id));

    expect(Support::audit())->toBe([]);
    assertDatabaseCount('schedule_changes', 0);
});

it('lets an SSG officer and a JPG admin save a session', function (Role $role): void {
    $event = Event::factory()->create();

    $saved = app(SaveSessionAction::class)->execute(Support::actor($role), sessionInput($event->id));

    expect($saved->id)->toBeInt();
})->with([
    'organizer' => Role::Organizer,
    'admin' => Role::Admin,
]);

it('refuses the other roles and audits the attempt', function (Role $role): void {
    $event = Event::factory()->create();
    $actor = Support::actor($role);

    $attempt = fn (): mixed => app(SaveSessionAction::class)->execute($actor, sessionInput($event->id));

    expect($attempt)->toThrow(ForbiddenException::class);
    assertDatabaseCount('event_sessions', 0);

    $audit = Support::audit();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('auth.denied')
        ->and($audit[0]['reason'])->toBe('events.sessions.save');
})->with([
    'tabulator' => Role::Tabulator,
    'publication' => Role::Publication,
    'volunteer' => Role::Volunteer,
]);

it('rejects invalid session input without writing anything', function (Closure $input, string $field): void {
    $event = Event::factory()->create();
    $actor = Support::actor(Role::Organizer);

    /** @var SaveSessionData $data */
    $data = $input($event->id);

    $attempt = fn (): mixed => app(SaveSessionAction::class)->execute($actor, $data);

    $exception = Thrown::by($attempt, EventValidationException::class);

    expect($exception->problemExtensions())->toHaveKey('errors.'.$field);
    assertDatabaseCount('event_sessions', 0);
    expect(Support::audit())->toBe([]);
})->with([
    'unknown venue' => [fn (int $id): SaveSessionData => sessionInput($id, venueId: 999), 'venue_id'],
    'end before start' => [fn (int $id): SaveSessionData => sessionInput($id, endsAt: '2026-12-14 00:30:00'), 'ends_at'],
    'long label' => [fn (int $id): SaveSessionData => sessionInput($id, label: str_repeat('a', 256)), 'label'],
    'day with two decimals' => [fn (int $id): SaveSessionData => sessionInput($id, day: '1.25'), 'day_number'],
    'negative day' => [fn (int $id): SaveSessionData => sessionInput($id, day: '-1'), 'day_number'],
    'day that is not a number' => [fn (int $id): SaveSessionData => sessionInput($id, day: 'one'), 'day_number'],
]);

it('reports an unknown event or a session of another event as not found', function (): void {
    $other = Event::factory()->create();
    $session = EventSession::factory()->create();
    $actor = Support::actor(Role::Organizer);

    expect(fn (): mixed => app(SaveSessionAction::class)->execute($actor, sessionInput($session->event_id + 1)))->toThrow(ModelNotFoundException::class);
    expect(fn (): mixed => app(SaveSessionAction::class)->execute($actor, sessionInput($other->id, $session->id)))->toThrow(ModelNotFoundException::class);
});

/**
 * @return list<int>
 */
function matchupEntries(int $eventId, string ...$codes): array
{
    return array_values(array_map(
        static fn (string $code): int => EventEntry::factory()->forEvent($eventId)->forTeam(TeamFactory::new()->createOne(['code' => $code])->id)->create()->id,
        $codes,
    ));
}

it('saves the teams that play in a new session and audits them', function (): void {
    $event = Event::factory()->create();
    [$bc, $ceat] = matchupEntries($event->id, 'BC', 'CEAT');

    $saved = app(SaveSessionAction::class)->execute(Support::actor(Role::Organizer), sessionInput($event->id, label: 'Elimination Day 1 · Game 1', entryIds: [$bc, $ceat]));

    expect(EventSession::query()->findOrFail($saved->id)->entries()->pluck('event_entries.id')->sort()->values()->all())->toBe([$bc, $ceat])
        ->and(Support::audit()[0]['after'])->toMatchArray(['entry_ids' => [$bc, $ceat]]);
});

it('changes the teams of a session once and writes nothing when they are the same', function (): void {
    $event = Event::factory()->create();
    [$bc, $ceat, $shs] = matchupEntries($event->id, 'BC', 'CEAT', 'SHS');
    $actor = Support::actor(Role::Organizer);
    $saved = app(SaveSessionAction::class)->execute($actor, sessionInput($event->id, entryIds: [$bc, $ceat]));

    app(SaveSessionAction::class)->execute($actor, sessionInput($event->id, $saved->id, entryIds: [$bc, $shs]));
    app(SaveSessionAction::class)->execute($actor, sessionInput($event->id, $saved->id, entryIds: [$bc, $shs]));
    app(SaveSessionAction::class)->execute($actor, sessionInput($event->id, $saved->id));

    $audit = Support::audit();

    expect(EventSession::query()->findOrFail($saved->id)->entries()->pluck('event_entries.id')->sort()->values()->all())->toBe([$bc, $shs])
        ->and($audit)->toHaveCount(2)
        ->and($audit[1]['before'])->toBe(['entry_ids' => [$bc, $ceat]])
        ->and($audit[1]['after'])->toBe(['entry_ids' => [$bc, $shs]]);
});

it('refuses a team that is not entered in the event of the session', function (): void {
    $event = Event::factory()->create();
    [$bc] = matchupEntries($event->id, 'BC');
    [$foreign] = matchupEntries(Event::factory()->create()->id, 'CEAT');

    $exception = Thrown::by(
        fn (): mixed => app(SaveSessionAction::class)->execute(Support::actor(Role::Organizer), sessionInput($event->id, entryIds: [$bc, $foreign])),
        EventValidationException::class,
    );

    expect($exception->problemExtensions())->toHaveKey('errors.entry_ids')
        ->and(Support::audit())->toBe([]);
    assertDatabaseCount('event_sessions', 0);
    assertDatabaseCount('event_session_entries', 0);
});
