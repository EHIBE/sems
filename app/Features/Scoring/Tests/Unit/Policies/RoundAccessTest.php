<?php

declare(strict_types=1);

use App\Features\Scoring\Exceptions\ForbiddenException;
use App\Features\Scoring\Policies\RoundAccess;
use App\Features\Scoring\Policies\RoundPolicy;
use App\Features\Scoring\Tests\Support\FakeActor;
use App\Features\Scoring\Tests\Support\RecordingAuditRecorder;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use App\Shared\Core\Problems\ProblemType;

it('lets the four staff roles read rounds and nobody else', function (Role $role, bool $allowed): void {
    $access = new RoundAccess(new RecordingAuditRecorder);

    expect($access->canRead(FakeActor::withRole($role)->toActorData()))->toBe($allowed);
})->with([
    'jpg_admin' => [Role::JpgAdmin, true],
    'ssg_officer' => [Role::SsgOfficer, true],
    'coa_member' => [Role::CoaMember, true],
    'tvp_staff' => [Role::TvpStaff, true],
    'volunteer' => [Role::Volunteer, false],
]);

it('lets only SSG officers and JPG admins manage rounds', function (Role $role, bool $allowed): void {
    $access = new RoundAccess(new RecordingAuditRecorder);

    expect($access->canManage(FakeActor::withRole($role)->toActorData()))->toBe($allowed);
})->with([
    'jpg_admin' => [Role::JpgAdmin, true],
    'ssg_officer' => [Role::SsgOfficer, true],
    'coa_member' => [Role::CoaMember, false],
    'tvp_staff' => [Role::TvpStaff, false],
    'volunteer' => [Role::Volunteer, false],
]);

it('lets only SSG officers delete rounds', function (Role $role, bool $allowed): void {
    $access = new RoundAccess(new RecordingAuditRecorder);

    expect($access->canDelete(FakeActor::withRole($role)->toActorData()))->toBe($allowed);
})->with([
    'jpg_admin' => [Role::JpgAdmin, false],
    'ssg_officer' => [Role::SsgOfficer, true],
    'coa_member' => [Role::CoaMember, false],
    'tvp_staff' => [Role::TvpStaff, false],
    'volunteer' => [Role::Volunteer, false],
]);

it('lets only COA members and the system set the official version of a round', function (Role $role, bool $allowed): void {
    $access = new RoundAccess(new RecordingAuditRecorder);

    expect($access->canSetOfficialVersion(FakeActor::withRole($role)->toActorData()))->toBe($allowed);
})->with([
    'jpg_admin' => [Role::JpgAdmin, false],
    'ssg_officer' => [Role::SsgOfficer, false],
    'coa_member' => [Role::CoaMember, true],
    'tvp_staff' => [Role::TvpStaff, false],
    'volunteer' => [Role::Volunteer, false],
]);

it('treats the system as able to set an official version but not to read or manage rounds', function (): void {
    $access = new RoundAccess(new RecordingAuditRecorder);
    $system = ActorData::system();

    expect($access->canSetOfficialVersion($system))->toBeTrue()
        ->and($access->canRead($system))->toBeFalse()
        ->and($access->canManage($system))->toBeFalse()
        ->and($access->canDelete($system))->toBeFalse();
});

it('gives judges and users without a role no access at all', function (ActorData $actor): void {
    $access = new RoundAccess(new RecordingAuditRecorder);

    expect($access->canRead($actor))->toBeFalse()
        ->and($access->canManage($actor))->toBeFalse()
        ->and($access->canDelete($actor))->toBeFalse()
        ->and($access->canSetOfficialVersion($actor))->toBeFalse();
})->with([
    'judge' => [FakeActor::judge()->toActorData()],
    'user without a role' => [new ActorData(ActorKind::User, 9, null, 'Roleless')],
]);

it('lets a manager through without an audit row', function (): void {
    $recorder = new RecordingAuditRecorder;

    new RoundAccess($recorder)->authorizeManagement(FakeActor::withRole(Role::SsgOfficer)->toActorData(), 4);

    expect($recorder->entries)->toBe([]);
});

it('refuses a non-manager with a forbidden problem and audits the denied attempt', function (Role $role): void {
    $recorder = new RecordingAuditRecorder;
    $actor = FakeActor::withRole($role)->toActorData();

    $attempt = function () use ($recorder, $actor): void {
        new RoundAccess($recorder)->authorizeManagement($actor, 12);
    };

    expect($attempt)->toThrow(ForbiddenException::class, 'You are not allowed to change rounds.');

    $entry = $recorder->entries[0];

    expect($recorder->entries)->toHaveCount(1)
        ->and($entry->action)->toBe(AuditAction::AuthDenied)
        ->and($entry->actor)->toBe($actor)
        ->and($entry->subject)->toBe(AuditSubject::Round)
        ->and($entry->subjectId)->toBe(12)
        ->and($entry->reason)->toBe('scoring.manage_rounds')
        ->and($entry->before)->toBeNull()
        ->and($entry->after)->toBeNull();
})->with([
    'coa_member' => Role::CoaMember,
    'tvp_staff' => Role::TvpStaff,
    'volunteer' => Role::Volunteer,
]);

it('audits a denied creation without a round id', function (): void {
    $recorder = new RecordingAuditRecorder;
    $actor = FakeActor::withRole(Role::TvpStaff)->toActorData();

    $attempt = function () use ($recorder, $actor): void {
        new RoundAccess($recorder)->authorizeManagement($actor, null);
    };

    expect($attempt)->toThrow(ForbiddenException::class);
    expect($recorder->entries[0]->subjectId)->toBeNull();
});

it('lets COA and the system through the official version check without an audit row', function (ActorData $actor): void {
    $recorder = new RecordingAuditRecorder;

    new RoundAccess($recorder)->authorizeOfficialVersion($actor, 4);

    expect($recorder->entries)->toBe([]);
})->with([
    'coa_member' => [FakeActor::withRole(Role::CoaMember)->toActorData()],
    'system' => [ActorData::system()],
]);

it('refuses everyone else the official version check and audits the denied attempt', function (ActorData $actor): void {
    $recorder = new RecordingAuditRecorder;

    $attempt = function () use ($recorder, $actor): void {
        new RoundAccess($recorder)->authorizeOfficialVersion($actor, 12);
    };

    expect($attempt)->toThrow(ForbiddenException::class, 'You are not allowed to set the official version of a round.');

    $entry = $recorder->entries[0];

    expect($recorder->entries)->toHaveCount(1)
        ->and($entry->action)->toBe(AuditAction::AuthDenied)
        ->and($entry->actor)->toBe($actor)
        ->and($entry->subject)->toBe(AuditSubject::Round)
        ->and($entry->subjectId)->toBe(12)
        ->and($entry->reason)->toBe('scoring.set_official_round_version');
})->with([
    'jpg_admin' => [FakeActor::withRole(Role::JpgAdmin)->toActorData()],
    'ssg_officer' => [FakeActor::withRole(Role::SsgOfficer)->toActorData()],
    'tvp_staff' => [FakeActor::withRole(Role::TvpStaff)->toActorData()],
    'volunteer' => [FakeActor::withRole(Role::Volunteer)->toActorData()],
    'judge' => [FakeActor::judge()->toActorData()],
]);

it('reports the refusals as 403 forbidden problems without leaking details', function (ForbiddenException $exception): void {
    expect($exception->problemType())->toBe(ProblemType::Forbidden)
        ->and($exception->problemType()->status())->toBe(403)
        ->and($exception->problemExtensions())->toBe([]);
})->with([
    'rounds' => [ForbiddenException::forRounds()],
    'deletion' => [ForbiddenException::forDeletion()],
    'official version' => [ForbiddenException::forOfficialVersion()],
]);

it('refuses everyone but an SSG officer the deletion check and audits the denied attempt', function (Role $role): void {
    $recorder = new RecordingAuditRecorder;
    $actor = FakeActor::withRole($role)->toActorData();

    $attempt = function () use ($recorder, $actor): void {
        new RoundAccess($recorder)->authorizeDeletion($actor, 12);
    };

    expect($attempt)->toThrow(ForbiddenException::class, 'You are not allowed to delete rounds.');

    $entry = $recorder->entries[0];

    expect($recorder->entries)->toHaveCount(1)
        ->and($entry->action)->toBe(AuditAction::AuthDenied)
        ->and($entry->actor)->toBe($actor)
        ->and($entry->subject)->toBe(AuditSubject::Round)
        ->and($entry->subjectId)->toBe(12)
        ->and($entry->reason)->toBe('scoring.delete_rounds');
})->with([
    'jpg_admin' => Role::JpgAdmin,
    'coa_member' => Role::CoaMember,
    'tvp_staff' => Role::TvpStaff,
    'volunteer' => Role::Volunteer,
]);

it('lets an SSG officer through the deletion check without an audit row', function (): void {
    $recorder = new RecordingAuditRecorder;

    new RoundAccess($recorder)->authorizeDeletion(FakeActor::withRole(Role::SsgOfficer)->toActorData(), 4);

    expect($recorder->entries)->toBe([]);
});

it('answers the policy abilities through the access rules', function (Role $role, bool $reads, bool $manages, bool $deletes): void {
    $policy = new RoundPolicy(new RoundAccess(new RecordingAuditRecorder));
    $actor = FakeActor::withRole($role);

    expect($policy->viewAny($actor))->toBe($reads)
        ->and($policy->view($actor))->toBe($reads)
        ->and($policy->create($actor))->toBe($manages)
        ->and($policy->update($actor))->toBe($manages)
        ->and($policy->delete($actor))->toBe($deletes)
        ->and($policy->deleteAny($actor))->toBe($deletes)
        ->and($policy->forceDelete($actor))->toBe($deletes);
})->with([
    'jpg_admin' => [Role::JpgAdmin, true, true, false],
    'ssg_officer' => [Role::SsgOfficer, true, true, true],
    'coa_member' => [Role::CoaMember, true, false, false],
    'tvp_staff' => [Role::TvpStaff, true, false, false],
    'volunteer' => [Role::Volunteer, false, false, false],
]);

it('denies a judge every policy ability', function (): void {
    $policy = new RoundPolicy(new RoundAccess(new RecordingAuditRecorder));
    $judge = FakeActor::judge();

    expect($policy->viewAny($judge))->toBeFalse()
        ->and($policy->view($judge))->toBeFalse()
        ->and($policy->create($judge))->toBeFalse()
        ->and($policy->update($judge))->toBeFalse()
        ->and($policy->delete($judge))->toBeFalse()
        ->and($policy->deleteAny($judge))->toBeFalse()
        ->and($policy->forceDelete($judge))->toBeFalse();
});
