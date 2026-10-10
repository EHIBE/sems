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
    foreach (Role::cases() as $role) {
        expect(Gate::forUser(Users::with($role))->allows($ability, Decision::class))->toBe(in_array($role->value, $allowed, true));
    }

    expect(Gate::forUser(Users::judge())->allows($ability, Decision::class))->toBeFalse();
    expect(Gate::forUser(Users::named('system'))->allows($ability, Decision::class))->toBe(in_array('system', $allowed, true));
})->with([
    'open' => ['open', ['coa_member']],
    'release' => ['release', ['coa_member']],
    'approve' => ['approve', ['coa_member']],
    'correct' => ['correct', ['coa_member']],
    'reject' => ['reject', ['coa_member']],
    'lock' => ['lock', ['coa_member']],
    'reopen' => ['reopen', ['coa_member']],
    'discard' => ['discard', ['coa_member']],
    'waivePhotos' => ['waivePhotos', ['coa_member']],
    'note' => ['note', ['coa_member']],
    'review' => ['review', ['coa_member']],
    'viewAny' => ['viewAny', ['jpg_admin', 'ssg_officer', 'coa_member', 'tvp_staff']],
    'expireClaims' => ['expireClaims', ['system']],
    'recordSuperseded' => ['recordSuperseded', ['system']],
    'checkQueueAge' => ['checkQueueAge', ['system']],
]);

it('denies every ability to a guest', function (string $ability): void {
    expect(Gate::forUser(null)->allows($ability, Decision::class))->toBeFalse();
})->with(['open', 'approve', 'correct', 'reject', 'lock', 'reopen', 'viewAny', 'expireClaims']);

it('denies the abilities nobody holds', function (string $ability): void {
    expect(Gate::forUser(Users::with(Role::CoaMember))->allows($ability, Decision::class))->toBeFalse();
})->with(['create', 'update', 'delete', 'forceDelete', 'restore']);
