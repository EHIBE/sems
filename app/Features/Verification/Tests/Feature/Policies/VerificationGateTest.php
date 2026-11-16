<?php

declare(strict_types=1);

use App\Features\Verification\Models\Decision;
use App\Features\Verification\Policies\VerificationPolicy;
use App\Features\Verification\Tests\Support\Users;
use App\Shared\Authorization\Role;
use Illuminate\Support\Facades\Gate;

it('registers the policy on the decision model', function (): void {
    $policy = Gate::getPolicyFor(Decision::class);

    expect(is_object($policy) ? $policy::class : null)->toBe(VerificationPolicy::class);
});

it('answers the abilities of the matrix for each role through the gate', function (string $ability, array $allowed): void {
    $allowed = in_array('admin', $allowed, true) ? [...$allowed, 'super_admin'] : $allowed;

    foreach (Role::cases() as $role) {
        expect(Gate::forUser(Users::with($role))->allows($ability, Decision::class))->toBe(in_array($role->value, $allowed, true));
    }

    expect(Gate::forUser(Users::judge())->allows($ability, Decision::class))->toBeFalse();
    expect(Gate::forUser(Users::named('system'))->allows($ability, Decision::class))->toBe(in_array('system', $allowed, true));
})->with([
    'open' => ['open', ['tabulator']],
    'release' => ['release', ['tabulator']],
    'approve' => ['approve', ['tabulator']],
    'correct' => ['correct', ['tabulator']],
    'reject' => ['reject', ['tabulator']],
    'lock' => ['lock', ['tabulator']],
    'reopen' => ['reopen', ['tabulator']],
    'discard' => ['discard', ['tabulator']],
    'waivePhotos' => ['waivePhotos', ['tabulator']],
    'note' => ['note', ['tabulator']],
    'review' => ['review', ['tabulator']],
    'viewAny' => ['viewAny', ['admin', 'organizer', 'tabulator', 'publication']],
    'expireClaims' => ['expireClaims', ['system']],
    'recordSuperseded' => ['recordSuperseded', ['system']],
    'checkQueueAge' => ['checkQueueAge', ['system']],
]);

it('denies every ability to a guest', function (string $ability): void {
    expect(Gate::forUser(null)->allows($ability, Decision::class))->toBeFalse();
})->with(['open', 'approve', 'correct', 'reject', 'lock', 'reopen', 'viewAny', 'expireClaims']);

it('denies the abilities nobody holds', function (string $ability): void {
    expect(Gate::forUser(Users::with(Role::Tabulator))->allows($ability, Decision::class))->toBeFalse();
})->with(['create', 'update', 'delete', 'forceDelete', 'restore']);
