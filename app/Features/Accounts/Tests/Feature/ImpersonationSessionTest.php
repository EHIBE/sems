<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Accounts\Support\ImpersonationSession;
use App\Features\Accounts\Tests\Support\AccountsTestSupport as Support;
use STS\FilamentImpersonate\ImpersonateManager;

use function Pest\Laravel\actingAs;

function impersonationManager(): ImpersonateManager
{
    return resolve(ImpersonateManager::class);
}

it('rotates the session id and the csrf token when an impersonation starts', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();
    $tabulator = User::factory()->tabulator()->create();
    actingAs($superAdmin);
    session()->put('password_hash_web', $superAdmin->password);
    $sessionId = session()->getId();
    $token = session()->token();

    expect(impersonationManager()->enter($superAdmin, $tabulator, 'web'))->toBeTrue();

    expect(session()->getId())->not->toBe($sessionId)
        ->and(session()->token())->not->toBe($token)
        ->and(session()->has('password_hash_web'))->toBeFalse()
        ->and(auth()->id())->toBe($tabulator->id)
        ->and(impersonationManager()->getImpersonatorId())->toBe($superAdmin->id);
});

it('rotates the session again and records the end when the super admin returns', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();
    $tabulator = User::factory()->tabulator()->create();
    actingAs($superAdmin);
    impersonationManager()->enter($superAdmin, $tabulator, 'web');
    $sessionId = session()->getId();

    expect(impersonationManager()->leave())->toBeTrue();

    expect(session()->getId())->not->toBe($sessionId)
        ->and(auth()->id())->toBe($superAdmin->id)
        ->and(impersonationManager()->isImpersonating())->toBeFalse()
        ->and(Support::audit('account.impersonation_ended'))->toBe([[
            'actor_type' => 'user',
            'actor_id' => $superAdmin->id,
            'impersonator_id' => null,
            'subject_type' => 'user',
            'subject_id' => $tabulator->id,
            'before' => null,
            'after' => null,
            'reason' => null,
        ]]);
});

it('records the end with the impersonator when the impersonated session is signed out from under it', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();
    $tabulator = User::factory()->tabulator()->create();
    actingAs($superAdmin);
    impersonationManager()->enter($superAdmin, $tabulator, 'web');

    auth()->guard('web')->logoutCurrentDevice();

    expect(Support::audit('account.impersonation_ended'))->toBe([[
        'actor_type' => 'user',
        'actor_id' => $tabulator->id,
        'impersonator_id' => $superAdmin->id,
        'subject_type' => 'user',
        'subject_id' => $tabulator->id,
        'before' => null,
        'after' => null,
        'reason' => ImpersonationSession::SESSION_ENDED_REASON,
    ]]);
});

it('records nothing when a session that is not impersonating is signed out', function (): void {
    actingAs(User::factory()->tabulator()->create());

    auth()->guard('web')->logoutCurrentDevice();

    expect(Support::audit('account.impersonation_ended'))->toBe([]);
});

it('signs out on return when the super admin password changed while viewing as', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();
    $tabulator = User::factory()->tabulator()->create();
    actingAs($superAdmin);
    impersonationManager()->enter($superAdmin, $tabulator, 'web');
    $superAdmin->forceFill(['password' => 'a-new-password-for-ehibe'])->save();

    impersonationManager()->leave();

    expect(auth()->guest())->toBeTrue()
        ->and(Support::audit('account.impersonation_ended')[0]['reason'] ?? null)->toBe(ImpersonationSession::PASSWORD_CHANGED_REASON)
        ->and(Support::audit('account.impersonation_ended')[0]['actor_id'] ?? null)->toBe($superAdmin->id);
});
