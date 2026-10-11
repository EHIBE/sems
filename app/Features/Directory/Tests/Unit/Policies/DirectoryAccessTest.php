<?php

declare(strict_types=1);

use App\Features\Directory\Exceptions\ForbiddenException;
use App\Features\Directory\Policies\DirectoryAccess;
use App\Features\Directory\Tests\Support\FakeActor;
use App\Features\Directory\Tests\Support\RecordingAuditRecorder;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use App\Shared\Core\Problems\ProblemType;

it('lets every staff role and volunteers read the directory', function (Role $role): void {
    $access = new DirectoryAccess(new RecordingAuditRecorder);

    expect($access->canRead(FakeActor::withRole($role)->toActorData()))->toBeTrue();
})->with([
    'jpg_admin' => Role::JpgAdmin,
    'ssg_officer' => Role::SsgOfficer,
    'coa_member' => Role::CoaMember,
    'tvp_staff' => Role::TvpStaff,
    'volunteer' => Role::Volunteer,
]);

it('lets only SSG officers and JPG admins manage the directory', function (Role $role, bool $allowed): void {
    $access = new DirectoryAccess(new RecordingAuditRecorder);

    expect($access->canManage(FakeActor::withRole($role)->toActorData()))->toBe($allowed);
})->with([
    'jpg_admin' => [Role::JpgAdmin, true],
    'ssg_officer' => [Role::SsgOfficer, true],
    'coa_member' => [Role::CoaMember, false],
    'tvp_staff' => [Role::TvpStaff, false],
    'volunteer' => [Role::Volunteer, false],
]);

it('neither reads nor manages the directory for judges and the system actor', function (ActorData $actor): void {
    $access = new DirectoryAccess(new RecordingAuditRecorder);

    expect($access->canRead($actor))->toBeFalse()
        ->and($access->canManage($actor))->toBeFalse();
})->with([
    'judge' => [FakeActor::judge()->toActorData()],
    'system' => [ActorData::system()],
    'user without a role' => [new ActorData(ActorKind::User, 9, null, 'Roleless')],
]);

it('lets a manager through without an audit row', function (): void {
    $recorder = new RecordingAuditRecorder;

    new DirectoryAccess($recorder)->authorizeManagement(
        FakeActor::withRole(Role::SsgOfficer)->toActorData(),
        AuditSubject::Department,
        4,
    );

    expect($recorder->entries)->toBe([]);
});

it('refuses a non-manager with a forbidden problem and audits the denied attempt', function (Role $role): void {
    $recorder = new RecordingAuditRecorder;
    $actor = FakeActor::withRole($role)->toActorData();

    $attempt = function () use ($recorder, $actor): void {
        new DirectoryAccess($recorder)->authorizeManagement($actor, AuditSubject::Venue, 12);
    };

    expect($attempt)->toThrow(ForbiddenException::class);

    $entry = $recorder->entries[0];

    expect($recorder->entries)->toHaveCount(1)
        ->and($entry->action)->toBe(AuditAction::AuthDenied)
        ->and($entry->actor)->toBe($actor)
        ->and($entry->subject)->toBe(AuditSubject::Venue)
        ->and($entry->subjectId)->toBe(12)
        ->and($entry->reason)->toBe('directory.manage')
        ->and($entry->before)->toBeNull()
        ->and($entry->after)->toBeNull();
})->with([
    'coa_member' => Role::CoaMember,
    'tvp_staff' => Role::TvpStaff,
    'volunteer' => Role::Volunteer,
]);

it('reports the refusal as a 403 forbidden problem without leaking details', function (): void {
    $exception = new ForbiddenException;

    expect($exception->problemType())->toBe(ProblemType::Forbidden)
        ->and($exception->problemType()->status())->toBe(403)
        ->and($exception->problemDetail())->toBe('You are not allowed to change the directory.')
        ->and($exception->problemExtensions())->toBe([]);
});
