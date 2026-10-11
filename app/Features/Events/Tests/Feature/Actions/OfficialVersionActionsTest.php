<?php

declare(strict_types=1);

use App\Features\Events\Actions\MarkEventLockedAction;
use App\Features\Events\Actions\SetOfficialVersionAction;
use App\Features\Events\Exceptions\ForbiddenException;
use App\Features\Events\Models\Event;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use Illuminate\Database\Eloquent\ModelNotFoundException;

it('points the event at an official version and audits the move', function (ActorData $actor): void {
    $event = Event::factory()->create();
    $versionId = Support::resultVersion($event->id);

    app(SetOfficialVersionAction::class)->execute($actor, $event->id, $versionId);

    expect(Event::query()->findOrFail($event->id)->official_version_id)->toBe($versionId);

    $audit = Support::audit();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('event.updated')
        ->and($audit[0]['actor_type'])->toBe($actor->kind->value)
        ->and($audit[0]['subject_id'])->toBe($event->id)
        ->and($audit[0]['edition_id'])->toBe($event->edition_id)
        ->and($audit[0]['before'])->toBe(['official_version_id' => null])
        ->and($audit[0]['after'])->toBe(['official_version_id' => $versionId]);
})->with([
    'coa_member' => fn (): ActorData => Support::actor(Role::CoaMember),
    'system' => ActorData::system(),
]);

it('clears the official version', function (): void {
    $actor = ActorData::system();
    $event = Event::factory()->create();
    $versionId = Support::resultVersion($event->id);
    app(SetOfficialVersionAction::class)->execute($actor, $event->id, $versionId);

    app(SetOfficialVersionAction::class)->execute($actor, $event->id, null);

    expect(Event::query()->findOrFail($event->id)->official_version_id)->toBeNull();
    expect(Support::audit())->toHaveCount(2);
});

it('audits nothing when the pointer already has that value', function (): void {
    $event = Event::factory()->create();

    app(SetOfficialVersionAction::class)->execute(ActorData::system(), $event->id, null);

    expect(Support::audit())->toBe([]);
});

it('refuses every actor except COA and the system and audits the attempt', function (ActorData $actor): void {
    $event = Event::factory()->create();
    $versionId = Support::resultVersion($event->id);

    $attempt = function () use ($actor, $event, $versionId): void {
        app(SetOfficialVersionAction::class)->execute($actor, $event->id, $versionId);
    };

    expect($attempt)->toThrow(ForbiddenException::class);
    expect(Event::query()->findOrFail($event->id)->official_version_id)->toBeNull();

    $audit = Support::audit();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('auth.denied')
        ->and($audit[0]['reason'])->toBe('events.official_version.set');
})->with([
    'ssg_officer' => fn (): ActorData => Support::actor(Role::SsgOfficer),
    'jpg_admin' => fn (): ActorData => Support::actor(Role::JpgAdmin),
    'tvp_staff' => fn (): ActorData => Support::actor(Role::TvpStaff),
    'volunteer' => fn (): ActorData => Support::actor(Role::Volunteer),
    'judge' => fn (): ActorData => new ActorData(ActorKind::Judge, 1, null, 'HYS-J03'),
]);

it('reports an unknown event as not found', function (): void {
    expect(function (): void {
        app(SetOfficialVersionAction::class)->execute(ActorData::system(), 999, null);
    })->toThrow(ModelNotFoundException::class);
    expect(function (): void {
        app(MarkEventLockedAction::class)->execute(ActorData::system(), 999, true);
    })->toThrow(ModelNotFoundException::class);
});

it('locks and unlocks an event with the clock of the application and audits both', function (): void {
    $now = Support::freezeClock('2026-12-14 04:00:00');
    $actor = Support::actor(Role::CoaMember);
    $event = Event::factory()->create();

    app(MarkEventLockedAction::class)->execute($actor, $event->id, true);

    $locked = Event::query()->findOrFail($event->id);

    expect($locked->isLocked())->toBeTrue()
        ->and($locked->locked_at?->equalTo($now))->toBeTrue();

    app(MarkEventLockedAction::class)->execute($actor, $event->id, false);

    expect(Event::query()->findOrFail($event->id)->isLocked())->toBeFalse();

    $audit = Support::audit();

    expect($audit)->toHaveCount(2)
        ->and($audit[0]['before'])->toBe(['locked_at' => null])
        ->and($audit[0]['after'])->toBe(['locked_at' => '2026-12-14T04:00:00+00:00'])
        ->and($audit[1]['before'])->toBe(['locked_at' => '2026-12-14T04:00:00+00:00'])
        ->and($audit[1]['after'])->toBe(['locked_at' => null]);
});

it('audits nothing when the lock already has that state', function (): void {
    $event = Event::factory()->create();

    app(MarkEventLockedAction::class)->execute(ActorData::system(), $event->id, false);

    expect(Support::audit())->toBe([]);
});

it('lets the system lock an event but refuses SSG, JPG, TVP and volunteers', function (): void {
    $event = Event::factory()->create();

    app(MarkEventLockedAction::class)->execute(ActorData::system(), $event->id, true);
    expect(Event::query()->findOrFail($event->id)->isLocked())->toBeTrue();

    foreach ([Role::SsgOfficer, Role::JpgAdmin, Role::TvpStaff, Role::Volunteer] as $role) {
        expect(function () use ($role, $event): void {
            app(MarkEventLockedAction::class)->execute(Support::actor($role), $event->id, false);
        })->toThrow(ForbiddenException::class);
    }

    expect(Event::query()->findOrFail($event->id)->isLocked())->toBeTrue();
});
