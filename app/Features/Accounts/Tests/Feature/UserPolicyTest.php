<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Accounts\Tests\Support\AccountsTestSupport as Support;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use Illuminate\Support\Facades\Gate;

it('allows an ability to the roles the access matrix names and to nobody else', function (string $ability, string $target, array $allowed): void {
    $subject = match ($target) {
        'staff' => User::factory()->tabulator()->create(),
        'volunteer' => User::factory()->volunteer()->create(),
        default => User::class,
    };

    $allowed = in_array('admin', $allowed, true) ? [...$allowed, 'super_admin'] : $allowed;

    foreach (Role::cases() as $role) {
        $actor = Support::userWithRole($role);

        expect(Gate::forUser($actor)->allows($ability, $subject))
            ->toBe(in_array($role->value, $allowed, true), "{$role->value} on {$ability} for {$target}");
    }

    expect(Gate::forUser(null)->allows($ability, $subject))->toBeFalse();
})->with([
    'viewAny' => ['viewAny', 'class', ['admin', 'organizer', 'tabulator']],
    'viewAnyStaff' => ['viewAnyStaff', 'class', ['admin']],
    'viewAnyVolunteer' => ['viewAnyVolunteer', 'class', ['admin', 'organizer', 'tabulator']],
    'create' => ['create', 'class', []],
    'createStaff' => ['createStaff', 'class', ['admin']],
    'createVolunteer' => ['createVolunteer', 'class', ['admin', 'organizer']],
    'deleteAny' => ['deleteAny', 'class', []],
    'forceDeleteAny' => ['forceDeleteAny', 'class', []],
    'restoreAny' => ['restoreAny', 'class', []],
    'reorder' => ['reorder', 'class', []],
    'view staff' => ['view', 'staff', ['admin']],
    'update staff' => ['update', 'staff', ['admin']],
    'deactivate staff' => ['deactivate', 'staff', ['admin']],
    'reactivate staff' => ['reactivate', 'staff', ['admin']],
    'resetPassword staff' => ['resetPassword', 'staff', ['admin']],
    'delete staff' => ['delete', 'staff', []],
    'forceDelete staff' => ['forceDelete', 'staff', []],
    'restore staff' => ['restore', 'staff', []],
    'replicate staff' => ['replicate', 'staff', []],
    'view volunteer' => ['view', 'volunteer', ['admin', 'organizer', 'tabulator']],
    'update volunteer' => ['update', 'volunteer', ['admin', 'organizer']],
    'deactivate volunteer' => ['deactivate', 'volunteer', ['admin', 'organizer']],
    'reactivate volunteer' => ['reactivate', 'volunteer', ['admin', 'organizer']],
    'resetPassword volunteer' => ['resetPassword', 'volunteer', ['admin', 'organizer']],
    'delete volunteer' => ['delete', 'volunteer', []],
    'forceDelete volunteer' => ['forceDelete', 'volunteer', []],
    'restore volunteer' => ['restore', 'volunteer', []],
    'replicate volunteer' => ['replicate', 'volunteer', []],
]);

it('lets a volunteer read only their own account', function (): void {
    $volunteer = User::factory()->volunteer()->create();
    $other = User::factory()->volunteer()->create();

    expect(Gate::forUser($volunteer)->allows('view', $volunteer))->toBeTrue()
        ->and(Gate::forUser($volunteer)->allows('view', $other))->toBeFalse()
        ->and(Gate::forUser($volunteer)->allows('update', $volunteer))->toBeFalse();
});

it('lets every account change only its own password', function (Role $role): void {
    $user = Support::userWithRole($role);
    $other = User::factory()->volunteer()->create();

    expect(Gate::forUser($user)->allows('changePassword', $user))->toBeTrue()
        ->and(Gate::forUser($user)->allows('changePassword', $other))->toBeFalse()
        ->and(Gate::forUser(null)->allows('changePassword', $user))->toBeFalse();
})->with([
    'admin' => [Role::Admin],
    'organizer' => [Role::Organizer],
    'tabulator' => [Role::Tabulator],
    'publication staff' => [Role::Publication],
    'volunteer' => [Role::Volunteer],
]);

it('treats an actor snapshot like the signed-in account', function (): void {
    $admin = Support::userWithRole(Role::Admin);
    $volunteer = User::factory()->volunteer()->create();

    expect(Gate::forUser($admin->toActorData())->allows('update', $volunteer))->toBeTrue()
        ->and(Gate::forUser($volunteer->toActorData())->allows('update', $volunteer))->toBeFalse()
        ->and(Gate::forUser($volunteer->toActorData())->allows('changePassword', $volunteer))->toBeTrue();
});

it('lets the system actor create accounts and nothing else', function (): void {
    $system = ActorData::system();
    $volunteer = User::factory()->volunteer()->create();

    expect(Gate::forUser($system)->allows('createStaff', User::class))->toBeTrue()
        ->and(Gate::forUser($system)->allows('createVolunteer', User::class))->toBeTrue()
        ->and(Gate::forUser($system)->allows('update', $volunteer))->toBeFalse()
        ->and(Gate::forUser($system)->allows('deactivate', $volunteer))->toBeFalse()
        ->and(Gate::forUser($system)->allows('resetPassword', $volunteer))->toBeFalse()
        ->and(Gate::forUser($system)->allows('changePassword', $volunteer))->toBeFalse();
});

it('gives a judge actor no account abilities, even when the judge id equals a user id', function (): void {
    $volunteer = User::factory()->volunteer()->create();
    $judge = new ActorData(ActorKind::Judge, $volunteer->id, null, 'Judge Reyes');

    expect(Gate::forUser($judge)->allows('createStaff', User::class))->toBeFalse()
        ->and(Gate::forUser($judge)->allows('createVolunteer', User::class))->toBeFalse()
        ->and(Gate::forUser($judge)->allows('viewAnyVolunteer', User::class))->toBeFalse()
        ->and(Gate::forUser($judge)->allows('view', $volunteer))->toBeFalse()
        ->and(Gate::forUser($judge)->allows('changePassword', $volunteer))->toBeFalse();
});
