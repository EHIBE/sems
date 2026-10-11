<?php

declare(strict_types=1);

use App\Features\Events\Actions\RescheduleSessionAction;
use App\Features\Events\DTOs\RescheduleSessionData;
use App\Features\Events\Events\ScheduleChanged;
use App\Features\Events\Exceptions\EventValidationException;
use App\Features\Events\Exceptions\ForbiddenException;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventSession;
use App\Features\Events\Models\ScheduleChange;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Features\Events\Tests\Support\FailingAuditRecorder;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use Database\Factories\VenueFactory;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Event as EventFacade;
use Tests\Support\CanonicalJson;
use Tests\Support\Thrown;

use function Pest\Laravel\assertDatabaseCount;

it('moves a session to another venue, logs the change and announces it after commit', function (): void {
    $actor = Support::actor(Role::SsgOfficer);
    $event = Event::factory()->create(['name' => 'Volleyball']);
    $covered = VenueFactory::new()->createOne(['name' => 'Covered Area 2']);
    $field = VenueFactory::new()->createOne(['name' => 'Open Field']);
    $session = EventSession::factory()->forEvent($event->id)->atVenue($covered->id)->startingAt('2026-12-14 01:00:00')->create();
    $announced = [];
    EventFacade::listen(ScheduleChanged::class, function (ScheduleChanged $changed) use (&$announced): void {
        $announced[] = $changed;
    });

    $moved = app(RescheduleSessionAction::class)->execute($actor, new RescheduleSessionData(
        $session->id,
        $field->id,
        CarbonImmutable::parse('2026-12-14 01:00:00', 'UTC'),
        null,
        'Rain on the court',
    ));

    expect($moved->venueId)->toBe($field->id)
        ->and($moved->venueName)->toBe('Open Field');

    $change = ScheduleChange::query()->sole();

    expect($change->event_session_id)->toBe($session->id)
        ->and($change->changed_by)->toBe($actor->id)
        ->and(CanonicalJson::of($change->before))->toBe(CanonicalJson::of(['venue_id' => $covered->id, 'venue' => 'Covered Area 2', 'starts_at' => '2026-12-14T01:00:00+00:00', 'ends_at' => null]))
        ->and(CanonicalJson::of($change->after))->toBe(CanonicalJson::of(['venue_id' => $field->id, 'venue' => 'Open Field', 'starts_at' => '2026-12-14T01:00:00+00:00', 'ends_at' => null]));

    $audit = Support::audit();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('event.rescheduled')
        ->and($audit[0]['subject_type'])->toBe('event_session')
        ->and($audit[0]['subject_id'])->toBe($session->id)
        ->and($audit[0]['edition_id'])->toBe($event->edition_id)
        ->and($audit[0]['reason'])->toBe('Rain on the court')
        ->and(CanonicalJson::of($audit[0]['before']))->toBe(CanonicalJson::of($change->before))
        ->and(CanonicalJson::of($audit[0]['after']))->toBe(CanonicalJson::of($change->after));

    expect($announced)->toHaveCount(1)
        ->and($announced[0]->editionId)->toBe($event->edition_id)
        ->and($announced[0]->eventId)->toBe($event->id)
        ->and($announced[0]->sessionId)->toBe($session->id)
        ->and($announced[0]->changedByUserId)->toBe($actor->id)
        ->and(CanonicalJson::of($announced[0]->before))->toBe(CanonicalJson::of($change->before))
        ->and(CanonicalJson::of($announced[0]->after))->toBe(CanonicalJson::of($change->after));
});

it('stores a new time as UTC whatever offset the input carries', function (): void {
    $session = EventSession::factory()->startingAt('2026-12-14 01:00:00')->create();

    app(RescheduleSessionAction::class)->execute(Support::actor(Role::SsgOfficer), new RescheduleSessionData(
        $session->id,
        null,
        CarbonImmutable::parse('2026-12-14 14:30:00', 'Asia/Manila'),
        CarbonImmutable::parse('2026-12-14 16:30:00', 'Asia/Manila'),
    ));

    $stored = EventSession::query()->findOrFail($session->id);

    expect($stored->starts_at->utc()->format('Y-m-d H:i:s'))->toBe('2026-12-14 06:30:00')
        ->and($stored->ends_at?->utc()->format('Y-m-d H:i:s'))->toBe('2026-12-14 08:30:00');
});

it('does nothing when the session already has that placement', function (): void {
    $session = EventSession::factory()->startingAt('2026-12-14 01:00:00')->create();
    $announced = [];
    EventFacade::listen(ScheduleChanged::class, function (ScheduleChanged $changed) use (&$announced): void {
        $announced[] = $changed;
    });

    app(RescheduleSessionAction::class)->execute(Support::actor(Role::SsgOfficer), new RescheduleSessionData(
        $session->id,
        null,
        CarbonImmutable::parse('2026-12-14 01:00:00', 'UTC'),
        null,
    ));

    assertDatabaseCount('schedule_changes', 0);
    expect(Support::audit())->toBe([])
        ->and($announced)->toBe([]);
});

it('lets an SSG officer and a JPG admin reschedule', function (Role $role): void {
    $session = EventSession::factory()->startingAt('2026-12-14 01:00:00')->create();

    app(RescheduleSessionAction::class)->execute(Support::actor($role), new RescheduleSessionData(
        $session->id,
        null,
        CarbonImmutable::parse('2026-12-14 02:00:00', 'UTC'),
        null,
    ));

    assertDatabaseCount('schedule_changes', 1);
})->with([
    'ssg_officer' => Role::SsgOfficer,
    'jpg_admin' => Role::JpgAdmin,
]);

it('refuses the other roles, audits the attempt and changes nothing', function (Role $role): void {
    $session = EventSession::factory()->startingAt('2026-12-14 01:00:00')->create();
    $actor = Support::actor($role);

    $attempt = fn (): mixed => app(RescheduleSessionAction::class)->execute($actor, new RescheduleSessionData(
        $session->id,
        null,
        CarbonImmutable::parse('2026-12-14 02:00:00', 'UTC'),
        null,
    ));

    expect($attempt)->toThrow(ForbiddenException::class);
    assertDatabaseCount('schedule_changes', 0);
    expect(EventSession::query()->findOrFail($session->id)->starts_at->utc()->format('H:i'))->toBe('01:00');

    $audit = Support::audit();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('auth.denied')
        ->and($audit[0]['subject_id'])->toBe($session->id)
        ->and($audit[0]['reason'])->toBe('events.sessions.reschedule');
})->with([
    'coa_member' => Role::CoaMember,
    'tvp_staff' => Role::TvpStaff,
    'volunteer' => Role::Volunteer,
]);

it('rejects an unknown venue and an end that is not after the start', function (Closure $input, string $field): void {
    $session = EventSession::factory()->startingAt('2026-12-14 01:00:00')->create();
    $actor = Support::actor(Role::SsgOfficer);

    /** @var RescheduleSessionData $data */
    $data = $input($session->id);

    $attempt = fn (): mixed => app(RescheduleSessionAction::class)->execute($actor, $data);

    $exception = Thrown::by($attempt, EventValidationException::class);

    expect($exception->problemExtensions())->toHaveKey('errors.'.$field);
    assertDatabaseCount('schedule_changes', 0);
})->with([
    'unknown venue' => [fn (int $id): RescheduleSessionData => new RescheduleSessionData($id, 999, CarbonImmutable::parse('2026-12-14 02:00:00', 'UTC'), null), 'venue_id'],
    'end before start' => [fn (int $id): RescheduleSessionData => new RescheduleSessionData($id, null, CarbonImmutable::parse('2026-12-14 02:00:00', 'UTC'), CarbonImmutable::parse('2026-12-14 01:00:00', 'UTC')), 'ends_at'],
    'end equals start' => [fn (int $id): RescheduleSessionData => new RescheduleSessionData($id, null, CarbonImmutable::parse('2026-12-14 02:00:00', 'UTC'), CarbonImmutable::parse('2026-12-14 02:00:00', 'UTC')), 'ends_at'],
]);

it('reports an unknown session as not found', function (): void {
    $attempt = fn (): mixed => app(RescheduleSessionAction::class)->execute(Support::actor(Role::SsgOfficer), new RescheduleSessionData(
        999,
        null,
        CarbonImmutable::parse('2026-12-14 02:00:00', 'UTC'),
        null,
    ));

    expect($attempt)->toThrow(ModelNotFoundException::class);
});

it('reports a session of a deleted event as not found', function (): void {
    $event = Event::factory()->create();
    $session = EventSession::factory()->forEvent($event->id)->create();
    $event->delete();

    $attempt = fn (): mixed => app(RescheduleSessionAction::class)->execute(Support::actor(Role::SsgOfficer), new RescheduleSessionData(
        $session->id,
        null,
        CarbonImmutable::parse('2026-12-14 09:00:00', 'UTC'),
        null,
    ));

    expect($attempt)->toThrow(ModelNotFoundException::class);
});

it('rolls the session, the change log and the announcement back when the audit row cannot be written', function (): void {
    $session = EventSession::factory()->startingAt('2026-12-14 01:00:00')->create();
    $actor = Support::actor(Role::SsgOfficer);
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);
    $announced = [];
    EventFacade::listen(ScheduleChanged::class, function (ScheduleChanged $changed) use (&$announced): void {
        $announced[] = $changed;
    });

    $attempt = fn (): mixed => app(RescheduleSessionAction::class)->execute($actor, new RescheduleSessionData(
        $session->id,
        null,
        CarbonImmutable::parse('2026-12-14 02:00:00', 'UTC'),
        null,
    ));

    expect($attempt)->toThrow(RuntimeException::class, 'The audit log is unavailable.');
    assertDatabaseCount('schedule_changes', 0);
    expect(EventSession::query()->findOrFail($session->id)->starts_at->utc()->format('H:i'))->toBe('01:00')
        ->and($announced)->toBe([]);
});
