<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Audit\Models\AuditLogEntry;
use App\Features\Audit\Policies\AuditLogEntryPolicy;
use App\Features\Audit\Tests\Support\AuditEntries;
use App\Shared\Authorization\Role;
use Illuminate\Support\Facades\Gate;

it('registers the policy for the audit log entry', function (): void {
    expect(Gate::getPolicyFor(AuditLogEntry::class))->toBeInstanceOf(AuditLogEntryPolicy::class);
});

it('lets only COA members and JPG administrators read the audit log', function (Role $role, bool $allowed): void {
    $entry = AuditEntries::create();
    $user = User::factory()->make(['role' => $role]);

    expect(Gate::forUser($user)->allows('viewAny', AuditLogEntry::class))->toBe($allowed)
        ->and(Gate::forUser($user)->allows('view', $entry))->toBe($allowed);
})->with([
    'jpg_admin' => [Role::JpgAdmin, true],
    'coa_member' => [Role::CoaMember, true],
    'ssg_officer' => [Role::SsgOfficer, false],
    'tvp_staff' => [Role::TvpStaff, false],
    'volunteer' => [Role::Volunteer, false],
]);

it('denies a guest every read of the audit log', function (): void {
    $entry = AuditEntries::create();

    expect(Gate::allows('viewAny', AuditLogEntry::class))->toBeFalse()
        ->and(Gate::allows('view', $entry))->toBeFalse();
});

it('denies every role every write ability, including COA and JPG', function (Role $role, string $ability): void {
    $entry = AuditEntries::create();
    $user = User::factory()->make(['role' => $role]);

    expect(Gate::forUser($user)->allows($ability, $entry))->toBeFalse()
        ->and(Gate::forUser($user)->allows($ability, AuditLogEntry::class))->toBeFalse();
})->with([
    'jpg_admin' => Role::JpgAdmin,
    'ssg_officer' => Role::SsgOfficer,
    'coa_member' => Role::CoaMember,
    'tvp_staff' => Role::TvpStaff,
    'volunteer' => Role::Volunteer,
])->with([
    'create',
    'update',
    'delete',
    'deleteAny',
    'restore',
    'restoreAny',
    'forceDelete',
    'forceDeleteAny',
    'replicate',
    'reorder',
]);

it('denies a guest every write ability', function (string $ability): void {
    $entry = AuditEntries::create();

    expect(Gate::allows($ability, $entry))->toBeFalse();
})->with(['create', 'update', 'delete', 'restore', 'forceDelete']);
