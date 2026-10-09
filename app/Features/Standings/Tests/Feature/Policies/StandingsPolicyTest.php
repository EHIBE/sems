<?php

declare(strict_types=1);

use App\Features\Standings\Models\StandingSnapshot;
use App\Features\Standings\Tests\Support\Users;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use Database\Factories\StandingSnapshotFactory;
use Illuminate\Support\Facades\Gate;

it('applies the documented standings rights per role through the gate', function (Role $role, bool $view, bool $recompute, bool $decide): void {
    $gate = Gate::forUser(Users::with($role));
    $snapshot = StandingSnapshotFactory::new()->createOne();

    foreach ([StandingSnapshot::class, $snapshot] as $target) {
        expect($gate->allows('viewAny', $target))->toBe($view);
        expect($gate->allows('view', $target))->toBe($view);
        expect($gate->allows('recompute', $target))->toBe($recompute);
        expect($gate->allows('recordTieDecision', $target))->toBe($decide);
    }
})->with([
    'jpg_admin' => [Role::JpgAdmin, true, false, false],
    'ssg_officer' => [Role::SsgOfficer, true, false, false],
    'coa_member' => [Role::CoaMember, true, true, true],
    'tvp_staff' => [Role::TvpStaff, true, false, false],
    'volunteer' => [Role::Volunteer, false, false, false],
]);

it('answers the same for a user and for the actor data of that user', function (Role $role): void {
    $user = Users::with($role);

    foreach (['viewAny', 'recompute', 'recordTieDecision'] as $ability) {
        expect(Gate::forUser($user->toActorData())->allows($ability, StandingSnapshot::class))->toBe(Gate::forUser($user)->allows($ability, StandingSnapshot::class));
    }
})->with([Role::JpgAdmin, Role::SsgOfficer, Role::CoaMember, Role::TvpStaff, Role::Volunteer]);

it('lets the system recompute and nothing else', function (): void {
    $gate = Gate::forUser(ActorData::system());

    expect($gate->allows('recompute', StandingSnapshot::class))->toBeTrue();
    expect($gate->allows('recordTieDecision', StandingSnapshot::class))->toBeFalse();
    expect($gate->allows('viewAny', StandingSnapshot::class))->toBeFalse();
});

it('denies a guest every ability', function (string $ability): void {
    expect(Gate::allows($ability, StandingSnapshot::class))->toBeFalse();
})->with(['viewAny', 'view', 'recompute', 'recordTieDecision']);
