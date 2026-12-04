<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Coverage\Contracts\CoverageBoard;
use App\Features\Coverage\Models\CoverageAssignment;
use App\Features\Coverage\Models\PublicationStaff;
use App\Features\Coverage\Models\Queries\EloquentCoverageBoard;
use App\Features\Coverage\Models\RoundEditorialStatus;
use App\Features\Coverage\Policies\CoverageAssignmentPolicy;
use App\Features\Coverage\Policies\PublicationStaffPolicy;
use App\Features\Coverage\Policies\RoundEditorialStatusPolicy;
use App\Features\Coverage\Providers\CoverageFeatureProvider;
use App\Shared\Authorization\Role;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

it('is listed in the bootstrap providers', function (): void {
    expect(require base_path('bootstrap/providers.php'))->toContain(CoverageFeatureProvider::class);
});

it('registers the matching policy for each coverage model', function (string $model, string $policy): void {
    expect(Gate::getPolicyFor($model) instanceof $policy)->toBeTrue();
})->with([
    'staff' => [PublicationStaff::class, PublicationStaffPolicy::class],
    'assignments' => [CoverageAssignment::class, CoverageAssignmentPolicy::class],
    'statuses' => [RoundEditorialStatus::class, RoundEditorialStatusPolicy::class],
]);

it('binds the coverage board', function (): void {
    expect(resolve(CoverageBoard::class))->toBeInstanceOf(EloquentCoverageBoard::class);
});

it('lets publication change every coverage model and nobody delete one', function (string $model, Model $record): void {
    $gate = Gate::forUser(User::factory()->make(['role' => Role::Publication]));

    expect($gate->allows('viewAny', $model))->toBeTrue()
        ->and($gate->allows('create', $model))->toBeTrue()
        ->and($gate->allows('update', $record))->toBeTrue()
        ->and($gate->allows('delete', $record))->toBeFalse();
})->with([
    'staff' => [PublicationStaff::class, fn (): PublicationStaff => new PublicationStaff],
    'assignments' => [CoverageAssignment::class, fn (): CoverageAssignment => new CoverageAssignment],
    'statuses' => [RoundEditorialStatus::class, fn (): RoundEditorialStatus => new RoundEditorialStatus],
]);

it('lets admin and super admin read but not change, and hides everything from the other roles', function (string $model, Model $record, Role $role, bool $reads): void {
    $gate = Gate::forUser(User::factory()->make(['role' => $role]));

    expect($gate->allows('viewAny', $model))->toBe($reads)
        ->and($gate->allows('view', $record))->toBe($reads)
        ->and($gate->allows('create', $model))->toBeFalse()
        ->and($gate->allows('update', $record))->toBeFalse();
})->with([
    'staff' => [PublicationStaff::class, fn (): PublicationStaff => new PublicationStaff],
    'assignments' => [CoverageAssignment::class, fn (): CoverageAssignment => new CoverageAssignment],
    'statuses' => [RoundEditorialStatus::class, fn (): RoundEditorialStatus => new RoundEditorialStatus],
])->with([
    'admin' => [Role::Admin, true],
    'super admin' => [Role::SuperAdmin, true],
    'organizer' => [Role::Organizer, false],
    'tabulator' => [Role::Tabulator, false],
    'volunteer' => [Role::Volunteer, false],
]);

it('denies guests', function (): void {
    expect(Gate::allows('viewAny', PublicationStaff::class))->toBeFalse();
});
