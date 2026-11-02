<?php

declare(strict_types=1);

use App\Features\Editions\Policies\OverallScoringPolicy;
use App\Features\Editions\Tests\Support\FakeActor;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;

it('lets every staff role view the overall scoring method and weights', function (Role $role, bool $allowed): void {
    $policy = new OverallScoringPolicy;
    $actor = FakeActor::withRole($role);

    expect($policy->viewAny($actor))->toBe($allowed)
        ->and($policy->view($actor))->toBe($allowed);
})->with([
    'jpg_admin' => [Role::JpgAdmin, true],
    'ssg_officer' => [Role::SsgOfficer, true],
    'coa_member' => [Role::CoaMember, true],
    'tvp_staff' => [Role::TvpStaff, true],
    'volunteer' => [Role::Volunteer, false],
]);

it('lets only the SSG officer change the overall scoring method and weights, as the access matrix says', function (Role $role, bool $allowed): void {
    expect((new OverallScoringPolicy)->update(FakeActor::withRole($role)))->toBe($allowed);
})->with([
    'ssg_officer' => [Role::SsgOfficer, true],
    'jpg_admin' => [Role::JpgAdmin, false],
    'coa_member' => [Role::CoaMember, false],
    'tvp_staff' => [Role::TvpStaff, false],
    'volunteer' => [Role::Volunteer, false],
]);

it('accepts the actor data object as well as an actor', function (): void {
    $data = new ActorData(ActorKind::User, 4, Role::SsgOfficer, 'Officer');

    expect((new OverallScoringPolicy)->update($data))->toBeTrue();
});

it('denies a judge and the system every overall scoring ability', function (ActorData $actor): void {
    $policy = new OverallScoringPolicy;

    expect($policy->viewAny($actor))->toBeFalse()
        ->and($policy->view($actor))->toBeFalse()
        ->and($policy->update($actor))->toBeFalse();
})->with([
    'judge' => new ActorData(ActorKind::Judge, 9, null, 'HYS-J03'),
    'system' => ActorData::system(),
]);

it('denies creating, deleting, restoring, replicating and reordering to every role', function (): void {
    $policy = new OverallScoringPolicy;

    expect($policy->create())->toBeFalse()
        ->and($policy->delete())->toBeFalse()
        ->and($policy->deleteAny())->toBeFalse()
        ->and($policy->restore())->toBeFalse()
        ->and($policy->restoreAny())->toBeFalse()
        ->and($policy->forceDelete())->toBeFalse()
        ->and($policy->forceDeleteAny())->toBeFalse()
        ->and($policy->replicate())->toBeFalse()
        ->and($policy->reorder())->toBeFalse();
});
