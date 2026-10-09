<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Scoring\Actions\PurgeRoundPointersAction;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\Filament\Ssg\Support\CurrentEditionEvents;
use App\Features\Scoring\Models\Queries\EloquentRoundCatalog;
use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Policies\RoundPolicy;
use App\Features\Scoring\Tests\Support\ScoringWorld;
use App\Shared\Authorization\Role;
use App\Shared\Rehearsal\PurgeOrder;
use App\Shared\Rehearsal\RehearsalPurger;
use Illuminate\Support\Facades\Gate;

it('binds the round catalog contract to its Eloquent implementation', function (): void {
    expect(app(RoundCatalog::class))->toBeInstanceOf(EloquentRoundCatalog::class);
});

it('registers the round policy', function (): void {
    expect(Gate::getPolicyFor(Round::class) instanceof RoundPolicy)->toBeTrue();
});

it('tags the round pointer purge as a rehearsal purger that runs at position 11', function (): void {
    ScoringWorld::catalog();
    $purgers = iterator_to_array(app()->tagged(RehearsalPurger::class), false);
    $ours = array_values(array_filter($purgers, fn (mixed $purger): bool => $purger instanceof PurgeRoundPointersAction));
    $attributes = new ReflectionClass(PurgeRoundPointersAction::class)->getAttributes(PurgeOrder::class);

    expect($ours)->toHaveCount(1)
        ->and($attributes)->toHaveCount(1)
        ->and($attributes[0]->newInstance()->position)->toBe(11);
});

it('shares one event name lookup for the duration of a request', function (): void {
    ScoringWorld::catalog();

    expect(app(CurrentEditionEvents::class))->toBe(app(CurrentEditionEvents::class));
});

it('lets an SSG officer view, create, update and delete rounds through the gate', function (): void {
    $gate = Gate::forUser(User::factory()->ssgOfficer()->make());
    $round = new Round;

    expect($gate->allows('viewAny', Round::class))->toBeTrue()
        ->and($gate->allows('view', $round))->toBeTrue()
        ->and($gate->allows('create', Round::class))->toBeTrue()
        ->and($gate->allows('update', $round))->toBeTrue()
        ->and($gate->allows('delete', $round))->toBeTrue()
        ->and($gate->allows('deleteAny', Round::class))->toBeTrue()
        ->and($gate->allows('forceDelete', $round))->toBeTrue();
});

it('lets a JPG admin view, create and update rounds but not delete them through the gate', function (): void {
    $gate = Gate::forUser(User::factory()->jpgAdmin()->make());
    $round = new Round;

    expect($gate->allows('viewAny', Round::class))->toBeTrue()
        ->and($gate->allows('view', $round))->toBeTrue()
        ->and($gate->allows('create', Round::class))->toBeTrue()
        ->and($gate->allows('update', $round))->toBeTrue()
        ->and($gate->allows('delete', $round))->toBeFalse()
        ->and($gate->allows('deleteAny', Round::class))->toBeFalse()
        ->and($gate->allows('forceDelete', $round))->toBeFalse();
});

it('lets COA and TVP staff view but not change rounds through the gate', function (Role $role): void {
    $gate = Gate::forUser(User::factory()->make(['role' => $role]));
    $round = new Round;

    expect($gate->allows('viewAny', Round::class))->toBeTrue()
        ->and($gate->allows('view', $round))->toBeTrue()
        ->and($gate->allows('create', Round::class))->toBeFalse()
        ->and($gate->allows('update', $round))->toBeFalse()
        ->and($gate->allows('delete', $round))->toBeFalse()
        ->and($gate->allows('deleteAny', Round::class))->toBeFalse()
        ->and($gate->allows('forceDelete', $round))->toBeFalse();
})->with([
    'coa_member' => Role::CoaMember,
    'tvp_staff' => Role::TvpStaff,
]);

it('denies volunteers every round ability through the gate', function (): void {
    $gate = Gate::forUser(User::factory()->volunteer()->make());
    $round = new Round;

    expect($gate->allows('viewAny', Round::class))->toBeFalse()
        ->and($gate->allows('view', $round))->toBeFalse()
        ->and($gate->allows('create', Round::class))->toBeFalse()
        ->and($gate->allows('update', $round))->toBeFalse()
        ->and($gate->allows('delete', $round))->toBeFalse();
});

it('denies guests every round ability through the gate', function (): void {
    $round = new Round;

    expect(Gate::allows('viewAny', Round::class))->toBeFalse()
        ->and(Gate::allows('view', $round))->toBeFalse()
        ->and(Gate::allows('create', Round::class))->toBeFalse()
        ->and(Gate::allows('update', $round))->toBeFalse()
        ->and(Gate::allows('delete', $round))->toBeFalse();
});

it('denies the abilities the policy does not define, even to the roles that manage rounds', function (string $ability): void {
    $gate = Gate::forUser(User::factory()->ssgOfficer()->make());

    expect($gate->allows($ability, new Round))->toBeFalse();
})->with(['restore', 'replicate', 'reorder']);
