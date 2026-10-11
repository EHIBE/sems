<?php

declare(strict_types=1);

use App\Features\Events\Actions\DeleteEventAction;
use App\Features\Events\Contracts\EventResultGuard;
use App\Features\Events\Exceptions\EventHasResultsException;
use App\Features\Events\Exceptions\ForbiddenException;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Models\EventSession;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Features\Events\Tests\Support\FailingAuditRecorder;
use App\Features\Events\Tests\Support\FakeEventResultGuard;
use App\Features\Events\Tests\Support\RecordingEventResultGuard;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\Role;
use App\Shared\Core\Problems\ProblemType;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Tests\Support\Thrown;

use function Pest\Laravel\assertSoftDeleted;

it('soft deletes an event and audits what was removed', function (): void {
    $actor = Support::actor(Role::SsgOfficer);
    $event = Event::factory()->create(['name' => 'Basketball']);

    app(DeleteEventAction::class)->execute($actor, $event->id);

    assertSoftDeleted('events', ['id' => $event->id]);
    expect(Event::query()->find($event->id))->toBeNull();

    $audit = Support::audit();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('event.updated')
        ->and($audit[0]['actor_id'])->toBe($actor->id)
        ->and($audit[0]['subject_type'])->toBe('event')
        ->and($audit[0]['subject_id'])->toBe($event->id)
        ->and($audit[0]['edition_id'])->toBe($event->edition_id)
        ->and($audit[0]['before'])->toMatchArray(['name' => 'Basketball'])
        ->and($audit[0]['after'])->toBe(['deleted' => true]);
});

it('keeps the sessions and entries of a deleted event so a restore brings them back', function (): void {
    $event = Event::factory()->create();
    EventSession::factory()->forEvent($event->id)->create();
    EventEntry::factory()->forEvent($event->id)->create();

    app(DeleteEventAction::class)->execute(Support::actor(Role::SsgOfficer), $event->id);

    expect(EventSession::query()->where('event_id', $event->id)->count())->toBe(1)
        ->and(EventEntry::query()->where('event_id', $event->id)->count())->toBe(1);
});

it('refuses every role except the SSG officer and audits the denied attempt', function (Role $role): void {
    $event = Event::factory()->create();
    $actor = Support::actor($role);

    $attempt = function () use ($actor, $event): void {
        app(DeleteEventAction::class)->execute($actor, $event->id);
    };

    expect($attempt)->toThrow(ForbiddenException::class);
    expect(Event::query()->find($event->id))->not->toBeNull();

    $audit = Support::audit();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('auth.denied')
        ->and($audit[0]['subject_id'])->toBe($event->id)
        ->and($audit[0]['reason'])->toBe('events.delete');
})->with([
    'jpg_admin' => Role::JpgAdmin,
    'coa_member' => Role::CoaMember,
    'tvp_staff' => Role::TvpStaff,
    'volunteer' => Role::Volunteer,
]);

it('refuses to delete an event that has an approved result', function (bool $locked): void {
    $factory = Event::factory();
    $event = $locked ? $factory->locked()->create() : $factory->create();

    if (! $locked) {
        $event->forceFill(['official_version_id' => Support::resultVersion($event->id)])->save();
    }

    $attempt = function () use ($event): void {
        app(DeleteEventAction::class)->execute(Support::actor(Role::SsgOfficer), $event->id);
    };

    $exception = Thrown::by($attempt, EventHasResultsException::class);

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed)
        ->and($exception->problemDetail())->toBe('This event has results and cannot be deleted.');
    expect(Event::query()->find($event->id))->not->toBeNull();
    expect(Support::audit())->toBe([]);
})->with([
    'official version' => false,
    'locked' => true,
]);

it('refuses to delete an event the result guard reports results for, even when nothing is approved', function (): void {
    app()->instance(EventResultGuard::class, new FakeEventResultGuard(true));
    $event = Event::factory()->create();

    $attempt = function () use ($event): void {
        app(DeleteEventAction::class)->execute(Support::actor(Role::SsgOfficer), $event->id);
    };

    $exception = Thrown::by($attempt, EventHasResultsException::class);

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed)
        ->and($exception->problemDetail())->toBe('This event has results and cannot be deleted.')
        ->and($exception->problemExtensions())->toBe(['event_id' => $event->id]);
    expect(Event::query()->find($event->id))->not->toBeNull();
    expect(Support::audit())->toBe([]);
});

it('deletes the event when the result guard reports no results', function (): void {
    app()->instance(EventResultGuard::class, new FakeEventResultGuard(false));
    $event = Event::factory()->create();

    app(DeleteEventAction::class)->execute(Support::actor(Role::SsgOfficer), $event->id);

    assertSoftDeleted('events', ['id' => $event->id]);
});

it('asks the guard about the event being deleted', function (): void {
    $guard = new RecordingEventResultGuard;
    app()->instance(EventResultGuard::class, $guard);
    $event = Event::factory()->create();

    app(DeleteEventAction::class)->execute(Support::actor(Role::SsgOfficer), $event->id);

    expect($guard->asked)->toBe([$event->id]);
});

it('does not consult the guard for a role that may not delete', function (): void {
    app()->instance(EventResultGuard::class, new FakeEventResultGuard(true));
    $event = Event::factory()->create();

    $attempt = function () use ($event): void {
        app(DeleteEventAction::class)->execute(Support::actor(Role::CoaMember), $event->id);
    };

    expect($attempt)->toThrow(ForbiddenException::class);
});

it('reports an unknown event as not found', function (): void {
    $attempt = function (): void {
        app(DeleteEventAction::class)->execute(Support::actor(Role::SsgOfficer), 999);
    };

    expect($attempt)->toThrow(ModelNotFoundException::class);
});

it('does not delete an event that is already deleted', function (): void {
    $event = Event::factory()->create();
    $event->delete();

    $attempt = function () use ($event): void {
        app(DeleteEventAction::class)->execute(Support::actor(Role::SsgOfficer), $event->id);
    };

    expect($attempt)->toThrow(ModelNotFoundException::class);
});

it('keeps the event when the audit row cannot be written', function (): void {
    $event = Event::factory()->create();
    $actor = Support::actor(Role::SsgOfficer);
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    $attempt = function () use ($actor, $event): void {
        app(DeleteEventAction::class)->execute($actor, $event->id);
    };

    expect($attempt)->toThrow(RuntimeException::class, 'The audit log is unavailable.');
    expect(Event::query()->find($event->id))->not->toBeNull();
});
