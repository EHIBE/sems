<?php

declare(strict_types=1);

use App\Features\Directory\Policies\CategoryPolicy;
use App\Features\Directory\Policies\DepartmentPolicy;
use App\Features\Directory\Policies\DirectoryAccess;
use App\Features\Directory\Policies\DirectoryPolicy;
use App\Features\Directory\Policies\VenuePolicy;
use App\Features\Directory\Tests\Support\FakeActor;
use App\Features\Directory\Tests\Support\RecordingAuditRecorder;
use App\Shared\Authorization\Role;

dataset('directory policies', function (): array {
    $access = new DirectoryAccess(new RecordingAuditRecorder);

    return [
        'departments' => [new DepartmentPolicy($access)],
        'categories' => [new CategoryPolicy($access)],
        'venues' => [new VenuePolicy($access)],
    ];
});

it('lets every role view and list directory records', function (DirectoryPolicy $policy, Role $role): void {
    $actor = FakeActor::withRole($role);

    expect($policy->viewAny($actor))->toBeTrue()
        ->and($policy->view($actor))->toBeTrue();
})->with('directory policies')->with([
    'jpg_admin' => Role::JpgAdmin,
    'ssg_officer' => Role::SsgOfficer,
    'coa_member' => Role::CoaMember,
    'tvp_staff' => Role::TvpStaff,
    'volunteer' => Role::Volunteer,
]);

it('lets only SSG officers and JPG admins create, update and delete', function (DirectoryPolicy $policy, Role $role, bool $allowed): void {
    $actor = FakeActor::withRole($role);

    expect($policy->create($actor))->toBe($allowed)
        ->and($policy->update($actor))->toBe($allowed)
        ->and($policy->delete($actor))->toBe($allowed)
        ->and($policy->deleteAny($actor))->toBe($allowed);
})->with('directory policies')->with([
    'jpg_admin' => [Role::JpgAdmin, true],
    'ssg_officer' => [Role::SsgOfficer, true],
    'coa_member' => [Role::CoaMember, false],
    'tvp_staff' => [Role::TvpStaff, false],
    'volunteer' => [Role::Volunteer, false],
]);

it('denies restoring, force deleting, replicating and reordering to every role', function (DirectoryPolicy $policy, Role $role): void {
    $actor = FakeActor::withRole($role);

    expect($policy->restore($actor))->toBeFalse()
        ->and($policy->restoreAny($actor))->toBeFalse()
        ->and($policy->forceDelete($actor))->toBeFalse()
        ->and($policy->forceDeleteAny($actor))->toBeFalse()
        ->and($policy->replicate($actor))->toBeFalse()
        ->and($policy->reorder($actor))->toBeFalse();
})->with('directory policies')->with([
    'jpg_admin' => Role::JpgAdmin,
    'ssg_officer' => Role::SsgOfficer,
    'coa_member' => Role::CoaMember,
    'tvp_staff' => Role::TvpStaff,
    'volunteer' => Role::Volunteer,
]);

it('denies a judge every directory ability', function (DirectoryPolicy $policy): void {
    $judge = FakeActor::judge();

    expect($policy->viewAny($judge))->toBeFalse()
        ->and($policy->view($judge))->toBeFalse()
        ->and($policy->create($judge))->toBeFalse()
        ->and($policy->update($judge))->toBeFalse()
        ->and($policy->delete($judge))->toBeFalse();
})->with('directory policies');
