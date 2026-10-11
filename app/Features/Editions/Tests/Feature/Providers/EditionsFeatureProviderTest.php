<?php

declare(strict_types=1);

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\Contracts\EditionCloseGuard;
use App\Features\Editions\Contracts\TieBreakRules;
use App\Features\Editions\Models\Edition;
use App\Features\Editions\Models\Queries\EloquentCurrentEdition;
use App\Features\Editions\Models\Queries\EloquentTieBreakRules;
use App\Features\Editions\Models\Queries\NoUnpublishedResults;
use App\Features\Editions\Models\TieBreakRule;
use App\Features\Editions\Policies\EditionPolicy;
use App\Features\Editions\Policies\TieBreakRulePolicy;
use App\Features\Editions\Tests\Support\Users;
use App\Shared\Authorization\Role;
use Illuminate\Support\Facades\Gate;

it('binds both query contracts to their Eloquent implementations', function (string $contract, string $implementation): void {
    /** @var class-string $expected */
    $expected = $implementation;

    expect(app($contract))->toBeInstanceOf($expected);
})->with([
    'current edition' => [CurrentEdition::class, EloquentCurrentEdition::class],
    'tie-break rules' => [TieBreakRules::class, EloquentTieBreakRules::class],
]);

it('hands out a fresh current edition query per resolution so it never holds a stale request', function (): void {
    expect(app(CurrentEdition::class))->not->toBe(app(CurrentEdition::class));
});

it('registers the matching policy for each edition model', function (string $model, string $policy): void {
    /** @var class-string $expected */
    $expected = $policy;

    expect(Gate::getPolicyFor($model))->toBeInstanceOf($expected);
})->with([
    'editions' => [Edition::class, EditionPolicy::class],
    'tie-break rules' => [TieBreakRule::class, TieBreakRulePolicy::class],
]);

it('answers every edition ability through the gate for each role', function (Role $role, bool $canView, bool $canManage): void {
    $gate = Gate::forUser(Users::with($role));

    expect($gate->allows('viewAny', Edition::class))->toBe($canView)
        ->and($gate->allows('create', Edition::class))->toBe($canManage)
        ->and($gate->allows('createRehearsal', Edition::class))->toBe($canManage)
        ->and($gate->allows('update', Edition::class))->toBe($canManage)
        ->and($gate->allows('activate', Edition::class))->toBe($canManage)
        ->and($gate->allows('close', Edition::class))->toBe($canManage)
        ->and($gate->allows('select', Edition::class))->toBe($canManage)
        ->and($gate->allows('delete', Edition::class))->toBeFalse();
})->with([
    'jpg_admin' => [Role::JpgAdmin, true, true],
    'ssg_officer' => [Role::SsgOfficer, true, true],
    'coa_member' => [Role::CoaMember, true, false],
    'tvp_staff' => [Role::TvpStaff, true, false],
    'volunteer' => [Role::Volunteer, false, false],
]);

it('answers every tie-break ability through the gate for each role', function (Role $role, bool $canView, bool $canUpdate): void {
    $gate = Gate::forUser(Users::with($role));

    expect($gate->allows('viewAny', TieBreakRule::class))->toBe($canView)
        ->and($gate->allows('update', TieBreakRule::class))->toBe($canUpdate)
        ->and($gate->allows('create', TieBreakRule::class))->toBeFalse()
        ->and($gate->allows('delete', TieBreakRule::class))->toBeFalse();
})->with([
    'ssg_officer' => [Role::SsgOfficer, true, true],
    'jpg_admin' => [Role::JpgAdmin, true, false],
    'coa_member' => [Role::CoaMember, true, false],
    'tvp_staff' => [Role::TvpStaff, true, false],
    'volunteer' => [Role::Volunteer, false, false],
]);

it('denies guests every edition and tie-break ability through the gate', function (string $ability, string $model): void {
    expect(Gate::allows($ability, $model))->toBeFalse();
})->with([
    'view editions' => ['viewAny', Edition::class],
    'create an edition' => ['create', Edition::class],
    'update an edition' => ['update', Edition::class],
    'activate an edition' => ['activate', Edition::class],
    'close an edition' => ['close', Edition::class],
    'select an edition' => ['select', Edition::class],
    'view tie-break rules' => ['viewAny', TieBreakRule::class],
    'update tie-break rules' => ['update', TieBreakRule::class],
]);

it('resolves the close guard and keeps a null default that reports nothing waiting', function (): void {
    expect(app(EditionCloseGuard::class))->toBeInstanceOf(EditionCloseGuard::class)
        ->and(new NoUnpublishedResults)->toBeInstanceOf(EditionCloseGuard::class)
        ->and(new NoUnpublishedResults()->unpublishedResults(7))->toBe(0);
});
