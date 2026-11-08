<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Directory\Contracts\DirectoryChangeFollowUp;
use App\Features\Directory\Models\Category;
use App\Features\Directory\Models\Team;
use App\Features\Directory\Models\Venue;
use App\Features\Directory\Policies\CategoryPolicy;
use App\Features\Directory\Policies\TeamPolicy;
use App\Features\Directory\Policies\VenuePolicy;
use App\Features\Directory\Providers\DirectoryFeatureProvider;
use App\Features\Directory\Support\NoDirectoryFollowUp;
use App\Shared\Authorization\Role;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

it('registers the matching policy for each directory model', function (string $model, string $policy): void {
    expect(Gate::getPolicyFor($model) instanceof $policy)->toBeTrue();
})->with([
    'teams' => [Team::class, TeamPolicy::class],
    'categories' => [Category::class, CategoryPolicy::class],
    'venues' => [Venue::class, VenuePolicy::class],
]);

it('lets an SSG officer manage every directory model through the gate', function (string $model, Model $record): void {
    $gate = Gate::forUser(User::factory()->organizer()->make());

    expect($gate->allows('viewAny', $model))->toBeTrue()
        ->and($gate->allows('create', $model))->toBeTrue()
        ->and($gate->allows('update', $record))->toBeTrue()
        ->and($gate->allows('delete', $record))->toBeTrue();
})->with([
    'teams' => [Team::class, fn (): Team => new Team],
    'categories' => [Category::class, fn (): Category => new Category],
    'venues' => [Venue::class, fn (): Venue => new Venue],
]);

it('lets read-only roles view but not change any directory model through the gate', function (string $model, Model $record, Role $role): void {
    $gate = Gate::forUser(User::factory()->make(['role' => $role]));

    expect($gate->allows('viewAny', $model))->toBeTrue()
        ->and($gate->allows('view', $record))->toBeTrue()
        ->and($gate->allows('create', $model))->toBeFalse()
        ->and($gate->allows('update', $record))->toBeFalse()
        ->and($gate->allows('delete', $record))->toBeFalse();
})->with([
    'teams' => [Team::class, fn (): Team => new Team],
    'categories' => [Category::class, fn (): Category => new Category],
    'venues' => [Venue::class, fn (): Venue => new Venue],
])->with([
    'tabulator' => Role::Tabulator,
    'publication' => Role::Publication,
    'volunteer' => Role::Volunteer,
]);

it('denies guests every directory ability through the gate', function (string $model, Model $record): void {
    expect(Gate::allows('viewAny', $model))->toBeFalse()
        ->and(Gate::allows('view', $record))->toBeFalse()
        ->and(Gate::allows('create', $model))->toBeFalse()
        ->and(Gate::allows('delete', $record))->toBeFalse();
})->with([
    'teams' => [Team::class, fn (): Team => new Team],
    'categories' => [Category::class, fn (): Category => new Category],
    'venues' => [Venue::class, fn (): Venue => new Venue],
]);

it('registers the follow-up that does nothing, which PublicRanking replaces', function (): void {
    new DirectoryFeatureProvider(app())->register();

    $default = resolve(DirectoryChangeFollowUp::class);
    $default->afterTeamChange();
    $default->afterCategoryChange();

    expect($default)->toBeInstanceOf(NoDirectoryFollowUp::class);
});
