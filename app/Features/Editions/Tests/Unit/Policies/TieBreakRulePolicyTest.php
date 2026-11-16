<?php

declare(strict_types=1);

use App\Features\Editions\Policies\TieBreakRulePolicy;
use App\Features\Editions\Tests\Support\FakeActor;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;

it('lets every staff role view the tie-break list', function (Role $role, bool $allowed): void {
    $policy = new TieBreakRulePolicy;
    $actor = FakeActor::withRole($role);

    expect($policy->viewAny($actor))->toBe($allowed)
        ->and($policy->view($actor))->toBe($allowed);
})->with([
    'admin' => [Role::Admin, true],
    'organizer' => [Role::Organizer, true],
    'tabulator' => [Role::Tabulator, true],
    'publication' => [Role::Publication, true],
    'volunteer' => [Role::Volunteer, false],
]);

it('lets only the SSG officer change the tie-break list, as the access matrix says', function (Role $role, bool $allowed): void {
    expect((new TieBreakRulePolicy)->update(FakeActor::withRole($role)))->toBe($allowed);
})->with([
    'organizer' => [Role::Organizer, true],
    'admin' => [Role::Admin, false],
    'tabulator' => [Role::Tabulator, false],
    'publication' => [Role::Publication, false],
    'volunteer' => [Role::Volunteer, false],
]);

it('accepts the actor data object as well as an actor', function (): void {
    $data = new ActorData(ActorKind::User, 4, Role::Organizer, 'Officer');

    expect((new TieBreakRulePolicy)->update($data))->toBeTrue();
});

it('denies a judge and the system every tie-break ability', function (ActorData $actor): void {
    $policy = new TieBreakRulePolicy;

    expect($policy->viewAny($actor))->toBeFalse()
        ->and($policy->view($actor))->toBeFalse()
        ->and($policy->update($actor))->toBeFalse();
})->with([
    'judge' => new ActorData(ActorKind::Judge, 9, null, 'HYS-J03'),
    'system' => ActorData::system(),
]);

it('denies creating, deleting, restoring, replicating and reordering to every role', function (): void {
    $policy = new TieBreakRulePolicy;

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
