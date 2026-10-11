<?php

declare(strict_types=1);

use App\Features\Editions\Policies\EditionPolicy;
use App\Features\Editions\Tests\Support\FakeActor;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;

it('lets every staff role view and list editions', function (Role $role, bool $allowed): void {
    $policy = new EditionPolicy;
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

it('lets only SSG officers and JPG admins create, update, activate, close and select editions', function (Role $role, bool $allowed): void {
    $policy = new EditionPolicy;
    $actor = FakeActor::withRole($role);

    expect($policy->create($actor))->toBe($allowed)
        ->and($policy->createRehearsal($actor))->toBe($allowed)
        ->and($policy->update($actor))->toBe($allowed)
        ->and($policy->activate($actor))->toBe($allowed)
        ->and($policy->close($actor))->toBe($allowed)
        ->and($policy->select($actor))->toBe($allowed);
})->with([
    'jpg_admin' => [Role::JpgAdmin, true],
    'ssg_officer' => [Role::SsgOfficer, true],
    'coa_member' => [Role::CoaMember, false],
    'tvp_staff' => [Role::TvpStaff, false],
    'volunteer' => [Role::Volunteer, false],
]);

it('accepts the actor data object as well as an actor', function (): void {
    $policy = new EditionPolicy;
    $data = new ActorData(ActorKind::User, 4, Role::SsgOfficer, 'Officer');

    expect($policy->viewAny($data))->toBeTrue()
        ->and($policy->update($data))->toBeTrue();
});

it('denies a judge and the system every edition ability', function (ActorData $actor): void {
    $policy = new EditionPolicy;

    expect($policy->viewAny($actor))->toBeFalse()
        ->and($policy->view($actor))->toBeFalse()
        ->and($policy->create($actor))->toBeFalse()
        ->and($policy->createRehearsal($actor))->toBeFalse()
        ->and($policy->update($actor))->toBeFalse()
        ->and($policy->activate($actor))->toBeFalse()
        ->and($policy->close($actor))->toBeFalse()
        ->and($policy->select($actor))->toBeFalse();
})->with([
    'judge' => new ActorData(ActorKind::Judge, 9, null, 'HYS-J03'),
    'system' => ActorData::system(),
]);

it('denies deleting, restoring, replicating and reordering to every role', function (): void {
    $policy = new EditionPolicy;

    expect($policy->delete())->toBeFalse()
        ->and($policy->deleteAny())->toBeFalse()
        ->and($policy->restore())->toBeFalse()
        ->and($policy->restoreAny())->toBeFalse()
        ->and($policy->forceDelete())->toBeFalse()
        ->and($policy->forceDeleteAny())->toBeFalse()
        ->and($policy->replicate())->toBeFalse()
        ->and($policy->reorder())->toBeFalse();
});
