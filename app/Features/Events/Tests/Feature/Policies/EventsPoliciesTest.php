<?php

declare(strict_types=1);

use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Models\EventSession;
use App\Features\Events\Models\PointsTableRow;
use App\Features\Events\Models\VolunteerAssignment;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * @return array<string, array{0: Role, 1: bool, 2: bool, 3: bool, 4: bool}>
 */
function schedulePolicyRows(): array
{
    return [
        'jpg_admin' => [Role::JpgAdmin, true, true, true, false],
        'ssg_officer' => [Role::SsgOfficer, true, true, true, true],
        'coa_member' => [Role::CoaMember, true, false, false, false],
        'tvp_staff' => [Role::TvpStaff, true, false, false, false],
        'volunteer' => [Role::Volunteer, false, false, false, false],
    ];
}

/**
 * @return array<string, array{0: Role, 1: bool, 2: bool, 3: bool, 4: bool}>
 */
function scoringPolicyRows(): array
{
    return [
        'jpg_admin' => [Role::JpgAdmin, true, false, false, false],
        'ssg_officer' => [Role::SsgOfficer, true, true, true, true],
        'coa_member' => [Role::CoaMember, true, false, false, false],
        'tvp_staff' => [Role::TvpStaff, true, false, false, false],
        'volunteer' => [Role::Volunteer, false, false, false, false],
    ];
}

it('applies the documented event, session and entry rights per role', function (Role $role, bool $viewAny, bool $create, bool $update, bool $delete, string $model): void {
    $gate = Gate::forUser(Support::user($role));

    expect($gate->allows('viewAny', $model))->toBe($viewAny)
        ->and($gate->allows('create', $model))->toBe($create)
        ->and($gate->allows('update', $model))->toBe($update)
        ->and($gate->allows('delete', $model))->toBe($delete)
        ->and($gate->allows('deleteAny', $model))->toBe($delete)
        ->and($gate->allows('restore', $model))->toBeFalse()
        ->and($gate->allows('forceDelete', $model))->toBeFalse()
        ->and($gate->allows('replicate', $model))->toBeFalse()
        ->and($gate->allows('reorder', $model))->toBeFalse();
})->with(schedulePolicyRows())->with([
    'events' => Event::class,
    'sessions' => EventSession::class,
    'entries' => EventEntry::class,
]);

it('applies the documented points table and assignment rights per role', function (Role $role, bool $viewAny, bool $create, bool $update, bool $delete, string $model): void {
    $gate = Gate::forUser(Support::user($role));

    expect($gate->allows('viewAny', $model))->toBe($viewAny)
        ->and($gate->allows('create', $model))->toBe($create)
        ->and($gate->allows('update', $model))->toBe($update)
        ->and($gate->allows('delete', $model))->toBe($delete)
        ->and($gate->allows('restore', $model))->toBeFalse()
        ->and($gate->allows('forceDelete', $model))->toBeFalse();
})->with(scoringPolicyRows())->with([
    'points table' => PointsTableRow::class,
    'volunteer assignments' => VolunteerAssignment::class,
]);

it('denies a guest every ability', function (string $model, string $ability): void {
    expect(Gate::allows($ability, $model))->toBeFalse();
})->with([
    'events' => Event::class,
    'sessions' => EventSession::class,
    'entries' => EventEntry::class,
    'points table' => PointsTableRow::class,
    'volunteer assignments' => VolunteerAssignment::class,
])->with(['viewAny', 'create', 'update', 'delete']);

it('lets staff view any record and a volunteer only the records of an assigned event', function (Closure $record): void {
    $volunteer = UserFactory::new()->volunteer()->createOne();
    $stranger = UserFactory::new()->volunteer()->createOne();
    $event = Event::factory()->create();
    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($volunteer->id)->create();
    $model = $record($event);

    expect(Gate::forUser($volunteer)->allows('view', $model))->toBeTrue()
        ->and(Gate::forUser($stranger)->allows('view', $model))->toBeFalse()
        ->and(Gate::forUser(Support::user(Role::TvpStaff))->allows('view', $model))->toBeTrue()
        ->and(Gate::forUser(Support::user(Role::CoaMember))->allows('view', $model))->toBeTrue()
        ->and(Gate::forUser(Support::user(Role::SsgOfficer))->allows('view', $model))->toBeTrue()
        ->and(Gate::forUser(Support::user(Role::JpgAdmin))->allows('view', $model))->toBeTrue()
        ->and(Gate::allows('view', $model))->toBeFalse();
})->with([
    'event' => fn (Event $event): Model => $event,
    'session' => fn (Event $event): Model => EventSession::factory()->forEvent($event->id)->create(),
    'entry' => fn (Event $event): Model => EventEntry::factory()->forEvent($event->id)->create(),
    'points table row' => fn (Event $event): Model => PointsTableRow::factory()->forEvent($event->id)->create(),
]);

it('lets a volunteer view only an own assignment while staff view any', function (): void {
    $volunteer = UserFactory::new()->volunteer()->createOne();
    $stranger = UserFactory::new()->volunteer()->createOne();
    $assignment = VolunteerAssignment::factory()->forVolunteer($volunteer->id)->create();

    expect(Gate::forUser($volunteer)->allows('view', $assignment))->toBeTrue()
        ->and(Gate::forUser($stranger)->allows('view', $assignment))->toBeFalse()
        ->and(Gate::forUser(Support::user(Role::SsgOfficer))->allows('view', $assignment))->toBeTrue()
        ->and(Gate::allows('view', $assignment))->toBeFalse();
});

it('lets only a volunteer list the own assignments', function (Role $role, bool $allowed): void {
    expect(Gate::forUser(Support::user($role))->allows('viewOwn', VolunteerAssignment::class))->toBe($allowed);
})->with([
    'jpg_admin' => [Role::JpgAdmin, false],
    'ssg_officer' => [Role::SsgOfficer, false],
    'coa_member' => [Role::CoaMember, false],
    'tvp_staff' => [Role::TvpStaff, false],
    'volunteer' => [Role::Volunteer, true],
]);

it('lets only COA and the system move the result pointers of an event', function (ActorData $actor, bool $allowed): void {
    $gate = Gate::forUser($actor);

    expect($gate->allows('setOfficialVersion', Event::class))->toBe($allowed)
        ->and($gate->allows('markLocked', Event::class))->toBe($allowed);
})->with([
    'coa_member' => [fn (): ActorData => Support::actor(Role::CoaMember), true],
    'system' => [ActorData::system(), true],
    'ssg_officer' => [fn (): ActorData => Support::actor(Role::SsgOfficer), false],
    'jpg_admin' => [fn (): ActorData => Support::actor(Role::JpgAdmin), false],
    'tvp_staff' => [fn (): ActorData => Support::actor(Role::TvpStaff), false],
    'volunteer' => [fn (): ActorData => Support::actor(Role::Volunteer), false],
    'judge' => [fn (): ActorData => new ActorData(ActorKind::Judge, 1, null, 'HYS-J03'), false],
]);

it('answers the same for a user and for the actor data of that user', function (Role $role): void {
    $user = Support::user($role);

    expect(Gate::forUser($user->toActorData())->allows('create', Event::class))->toBe(Gate::forUser($user)->allows('create', Event::class))
        ->and(Gate::forUser($user->toActorData())->allows('update', PointsTableRow::class))->toBe(Gate::forUser($user)->allows('update', PointsTableRow::class));
})->with([Role::JpgAdmin, Role::SsgOfficer, Role::CoaMember, Role::TvpStaff, Role::Volunteer]);
