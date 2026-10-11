<?php

declare(strict_types=1);

use App\Features\Events\Actions\DeleteSessionAction;
use App\Features\Events\Contracts\EventResultGuard;
use App\Features\Events\Exceptions\EventHasResultsException;
use App\Features\Events\Exceptions\ForbiddenException;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventSession;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Features\Events\Tests\Support\FakeEventResultGuard;
use App\Shared\Authorization\Role;
use App\Shared\Core\Problems\ProblemType;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Tests\Support\Thrown;

use function Pest\Laravel\assertSoftDeleted;

it('soft deletes a session and audits it', function (): void {
    $actor = Support::actor(Role::SsgOfficer);
    $session = EventSession::factory()->labelled('Round 1')->create();

    app(DeleteSessionAction::class)->execute($actor, $session->id);

    assertSoftDeleted('event_sessions', ['id' => $session->id]);

    $audit = Support::audit();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('event.updated')
        ->and($audit[0]['actor_id'])->toBe($actor->id)
        ->and($audit[0]['subject_type'])->toBe('event_session')
        ->and($audit[0]['subject_id'])->toBe($session->id)
        ->and($audit[0]['before'])->toMatchArray(['event_id' => $session->event_id, 'label' => 'Round 1'])
        ->and($audit[0]['after'])->toBe(['deleted' => true]);
});

it('refuses every role except the SSG officer and audits the denied attempt', function (Role $role): void {
    $session = EventSession::factory()->create();
    $actor = Support::actor($role);

    $attempt = function () use ($actor, $session): void {
        app(DeleteSessionAction::class)->execute($actor, $session->id);
    };

    expect($attempt)->toThrow(ForbiddenException::class);
    expect(EventSession::query()->find($session->id))->not->toBeNull();

    $audit = Support::audit();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('auth.denied')
        ->and($audit[0]['reason'])->toBe('events.sessions.delete');
})->with([
    'jpg_admin' => Role::JpgAdmin,
    'coa_member' => Role::CoaMember,
    'tvp_staff' => Role::TvpStaff,
    'volunteer' => Role::Volunteer,
]);

it('refuses to delete a session of an event that has an approved result', function (): void {
    $event = Event::factory()->locked()->create();
    $session = EventSession::factory()->forEvent($event->id)->create();

    $attempt = function () use ($session): void {
        app(DeleteSessionAction::class)->execute(Support::actor(Role::SsgOfficer), $session->id);
    };

    $exception = Thrown::by($attempt, EventHasResultsException::class);

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed);
    expect(EventSession::query()->find($session->id))->not->toBeNull();
    expect(Support::audit())->toBe([]);
});

it('deletes a session even when the result guard reports results for the event', function (): void {
    app()->instance(EventResultGuard::class, new FakeEventResultGuard(true));
    $session = EventSession::factory()->create();

    app(DeleteSessionAction::class)->execute(Support::actor(Role::SsgOfficer), $session->id);

    assertSoftDeleted('event_sessions', ['id' => $session->id]);
});

it('reports an unknown session as not found', function (): void {
    $attempt = function (): void {
        app(DeleteSessionAction::class)->execute(Support::actor(Role::SsgOfficer), 999);
    };

    expect($attempt)->toThrow(ModelNotFoundException::class);
});
