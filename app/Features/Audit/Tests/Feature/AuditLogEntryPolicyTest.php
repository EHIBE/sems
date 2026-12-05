<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Audit\Models\AuditLogEntry;
use App\Features\Audit\Policies\AuditLogEntryPolicy;
use App\Features\Audit\Tests\Support\AuditEntries;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use Illuminate\Support\Facades\Gate;

it('registers the policy for the audit log entry', function (): void {
    expect(Gate::getPolicyFor(AuditLogEntry::class))->toBeInstanceOf(AuditLogEntryPolicy::class);
});

it('lets only COA members and JPG administrators read the audit log', function (Role $role, bool $allowed): void {
    $entry = AuditEntries::create(['actor_type' => ActorKind::Judge, 'actor_id' => 3]);
    $user = User::factory()->make(['role' => $role]);

    expect(Gate::forUser($user)->allows('viewAny', AuditLogEntry::class))->toBe($allowed)
        ->and(Gate::forUser($user)->allows('view', $entry))->toBe($allowed);
})->with([
    'admin' => [Role::Admin, true],
    'tabulator' => [Role::Tabulator, true],
    'organizer' => [Role::Organizer, false],
    'publication' => [Role::Publication, false],
    'volunteer' => [Role::Volunteer, false],
]);

it('lets the tabulator open only rows of a tabulator, a volunteer or a judge, and the administrator every row', function (ActorKind $kind, ?Role $actorRole, bool $tabulatorOpens): void {
    $entry = AuditEntries::create(['actor_type' => $kind, 'actor_id' => $kind === ActorKind::System ? null : 3]);
    $tabulator = User::factory()->make(['role' => Role::Tabulator]);

    expect(Gate::forUser($tabulator)->allows('view', [$entry, $actorRole]))->toBe($tabulatorOpens)
        ->and(Gate::forUser(User::factory()->make(['role' => Role::Admin]))->allows('view', [$entry, $actorRole]))->toBeTrue()
        ->and(Gate::forUser(User::factory()->make(['role' => Role::SuperAdmin]))->allows('view', [$entry, $actorRole]))->toBeTrue();
})->with([
    'tabulator' => [ActorKind::User, Role::Tabulator, true],
    'volunteer' => [ActorKind::User, Role::Volunteer, true],
    'judge' => [ActorKind::Judge, null, true],
    'organizer' => [ActorKind::User, Role::Organizer, false],
    'publication' => [ActorKind::User, Role::Publication, false],
    'administrator' => [ActorKind::User, Role::Admin, false],
    'super administrator' => [ActorKind::User, Role::SuperAdmin, false],
    'user whose role is unknown' => [ActorKind::User, null, false],
    'system' => [ActorKind::System, null, false],
]);

it('lets the SSG officer open only an allowed row written by an organizer', function (ActorKind $kind, ?Role $actorRole, bool $opens): void {
    $entry = AuditEntries::create(['actor_type' => $kind, 'actor_id' => $kind === ActorKind::System ? null : 3, 'action' => AuditAction::EventUpdated, 'subject_type' => AuditSubject::Event]);
    $organizer = User::factory()->make(['role' => Role::Organizer]);

    expect(Gate::forUser($organizer)->allows('viewScoped', [$entry, $actorRole]))->toBe($opens)
        ->and(Gate::forUser($organizer)->allows('view', [$entry, $actorRole]))->toBeFalse();
})->with([
    'organizer' => [ActorKind::User, Role::Organizer, true],
    'tabulator' => [ActorKind::User, Role::Tabulator, false],
    'volunteer' => [ActorKind::User, Role::Volunteer, false],
    'administrator' => [ActorKind::User, Role::Admin, false],
    'judge' => [ActorKind::Judge, null, false],
    'system' => [ActorKind::System, null, false],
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
    'admin' => Role::Admin,
    'organizer' => Role::Organizer,
    'tabulator' => Role::Tabulator,
    'publication' => Role::Publication,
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
