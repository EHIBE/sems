<?php

declare(strict_types=1);

use App\Features\Verification\Policies\VerificationAccess;
use App\Features\Verification\Policies\VerificationPolicy;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;

function verificationPolicy(): VerificationPolicy
{
    return new VerificationPolicy(new VerificationAccess);
}

function verificationActor(?Role $role, ActorKind $kind = ActorKind::User, ?int $id = 1): ActorData
{
    return new ActorData($kind, $id, $role, 'Someone');
}

function verificationAllows(string $ability, ActorData $actor): bool
{
    $policy = verificationPolicy();

    return match ($ability) {
        'open' => $policy->open($actor),
        'release' => $policy->release($actor),
        'approve' => $policy->approve($actor),
        'correct' => $policy->correct($actor),
        'reject' => $policy->reject($actor),
        'lock' => $policy->lock($actor),
        'reopen' => $policy->reopen($actor),
        'discard' => $policy->discard($actor),
        'waivePhotos' => $policy->waivePhotos($actor),
        'note' => $policy->note($actor),
        'review' => $policy->review($actor),
        'expireClaims' => $policy->expireClaims($actor),
        'recordSuperseded' => $policy->recordSuperseded($actor),
        'checkQueueAge' => $policy->checkQueueAge($actor),
        default => throw new LogicException("Unknown ability {$ability}."),
    };
}

dataset('verification tabulator only abilities', [
    'open' => 'open',
    'release' => 'release',
    'approve' => 'approve',
    'correct' => 'correct',
    'reject' => 'reject',
    'lock' => 'lock',
    'reopen' => 'reopen',
    'discard' => 'discard',
    'waivePhotos' => 'waivePhotos',
    'note' => 'note',
    'review' => 'review',
]);

dataset('verification system only abilities', [
    'expireClaims' => 'expireClaims',
    'recordSuperseded' => 'recordSuperseded',
    'checkQueueAge' => 'checkQueueAge',
]);

it('lets a COA member and nobody else use the COA abilities', function (string $ability): void {
    expect(verificationAllows($ability, verificationActor(Role::Tabulator)))->toBeTrue();

    foreach ([Role::Admin, Role::Organizer, Role::Publication, Role::Volunteer] as $role) {
        expect(verificationAllows($ability, verificationActor($role)))->toBeFalse();
    }

    expect(verificationAllows($ability, ActorData::system()))->toBeFalse();
    expect(verificationAllows($ability, verificationActor(null, ActorKind::Judge, 9)))->toBeFalse();
    expect(verificationAllows($ability, verificationActor(Role::Tabulator, ActorKind::Judge, 9)))->toBeFalse();
    expect(verificationAllows($ability, verificationActor(Role::Tabulator, ActorKind::User, null)))->toBeFalse();
})->with('verification tabulator only abilities');

it('lets only the system run the scheduled work', function (string $ability): void {
    expect(verificationAllows($ability, ActorData::system()))->toBeTrue();

    foreach (Role::cases() as $role) {
        expect(verificationAllows($ability, verificationActor($role)))->toBeFalse();
    }

    expect(verificationAllows($ability, verificationActor(null, ActorKind::Judge, 9)))->toBeFalse();
})->with('verification system only abilities');

it('lets the four staff roles read decisions and nobody else', function (): void {
    $policy = verificationPolicy();

    foreach ([Role::Admin, Role::Organizer, Role::Tabulator, Role::Publication] as $role) {
        expect($policy->viewAny(verificationActor($role)))->toBeTrue();
        expect($policy->view(verificationActor($role)))->toBeTrue();
    }

    expect($policy->viewAny(verificationActor(Role::Volunteer)))->toBeFalse();
    expect($policy->view(verificationActor(Role::Volunteer)))->toBeFalse();
    expect($policy->viewAny(ActorData::system()))->toBeFalse();
    expect($policy->viewAny(verificationActor(null, ActorKind::Judge, 9)))->toBeFalse();
});

it('allows nobody to write, delete or restore a decision through the model abilities', function (): void {
    $policy = verificationPolicy();

    expect($policy->create())->toBeFalse();
    expect($policy->update())->toBeFalse();
    expect($policy->delete())->toBeFalse();
    expect($policy->deleteAny())->toBeFalse();
    expect($policy->restore())->toBeFalse();
    expect($policy->restoreAny())->toBeFalse();
    expect($policy->forceDelete())->toBeFalse();
    expect($policy->forceDeleteAny())->toBeFalse();
    expect($policy->replicate())->toBeFalse();
    expect($policy->reorder())->toBeFalse();
});
