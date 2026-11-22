<?php

declare(strict_types=1);

use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;

it('carries no impersonator unless one is given', function (): void {
    $actor = new ActorData(ActorKind::User, 7, Role::Tabulator, 'Maria Santos');

    expect($actor->impersonatorId)->toBeNull()
        ->and($actor->impersonatedBy(null)->impersonatorId)->toBeNull();
});

it('stamps the impersonator on a user actor and keeps the rest', function (): void {
    $actor = new ActorData(ActorKind::User, 7, Role::Tabulator, 'Maria Santos')->impersonatedBy(1);

    expect($actor->impersonatorId)->toBe(1)
        ->and($actor->id)->toBe(7)
        ->and($actor->role)->toBe(Role::Tabulator)
        ->and($actor->name)->toBe('Maria Santos');
});

it('never stamps a user as their own impersonator', function (): void {
    $actor = new ActorData(ActorKind::User, 1, Role::SuperAdmin, 'EHIBE')->impersonatedBy(1);

    expect($actor->impersonatorId)->toBeNull();
});

it('never stamps the system or a judge', function (ActorData $actor): void {
    expect($actor->impersonatedBy(1)->impersonatorId)->toBeNull();
})->with([
    'system' => [ActorData::system()],
    'judge' => [new ActorData(ActorKind::Judge, 4, null, 'Judge')],
]);

it('gives an impersonated super admin no admin rights beyond the target role', function (): void {
    $actor = new ActorData(ActorKind::User, 7, Role::Tabulator, 'Maria Santos')->impersonatedBy(1);

    expect($actor->hasRole(Role::Admin))->toBeFalse()
        ->and($actor->hasRole(Role::SuperAdmin))->toBeFalse()
        ->and($actor->hasRole(Role::Tabulator))->toBeTrue();
});
