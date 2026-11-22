<?php

declare(strict_types=1);

use App\Features\Accounts\Actions\StartImpersonationAction;
use App\Features\Accounts\DTOs\AccountTargetData;
use App\Features\Accounts\Models\User;
use App\Features\Accounts\Tests\Support\AccountsTestSupport as Support;
use App\Features\Accounts\Tests\Support\FailingAuditRecorder;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\Role;
use Illuminate\Auth\Access\AuthorizationException;

it('records the start of an impersonation with the super admin as actor and the target as subject', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();
    $tabulator = User::factory()->tabulator()->create();

    app(StartImpersonationAction::class)->execute($superAdmin->toActorData(), new AccountTargetData($tabulator->id));

    expect(Support::audit('account.impersonation_started'))->toBe([[
        'actor_type' => 'user',
        'actor_id' => $superAdmin->id,
        'impersonator_id' => null,
        'subject_type' => 'user',
        'subject_id' => $tabulator->id,
        'before' => null,
        'after' => ['role' => 'tabulator'],
        'reason' => null,
    ]]);
});

it('refuses every role but the super admin and audits the refusal', function (Role $role): void {
    $actor = Support::userWithRole($role);
    $tabulator = User::factory()->tabulator()->create();

    expect(fn () => app(StartImpersonationAction::class)->execute($actor->toActorData(), new AccountTargetData($tabulator->id)))
        ->toThrow(AuthorizationException::class, 'Only a super administrator can view SEMS as another account.');

    expect(Support::audit('account.impersonation_started'))->toBe([])
        ->and(Support::audit('auth.denied')[0]['reason'] ?? null)->toBe('Denied accounts ability: impersonate')
        ->and(Support::audit('auth.denied')[0]['subject_id'] ?? null)->toBe($tabulator->id);
})->with([
    'admin' => [Role::Admin],
    'organizer' => [Role::Organizer],
    'tabulator' => [Role::Tabulator],
    'publication' => [Role::Publication],
    'volunteer' => [Role::Volunteer],
]);

it('refuses a target that cannot be viewed as with its plain reason and audits it', /** @param Closure(User): User $target */ function (Closure $target, string $reason): void {
    $superAdmin = User::factory()->superAdmin()->create();

    expect(fn () => app(StartImpersonationAction::class)->execute($superAdmin->toActorData(), new AccountTargetData($target($superAdmin)->id)))
        ->toThrow(AuthorizationException::class, $reason);

    expect(Support::audit('account.impersonation_started'))->toBe([])
        ->and(Support::audit('auth.denied'))->toHaveCount(1);
})->with([
    'own account' => [fn (User $superAdmin): User => $superAdmin, 'This is your own account.'],
    'another super admin' => [fn (): User => User::factory()->superAdmin()->create(), 'A super administrator account cannot be viewed as.'],
    'volunteer' => [fn (): User => User::factory()->volunteer()->create(), 'Volunteer accounts sign in to the volunteer app, not a panel.'],
    'inactive' => [fn (): User => User::factory()->organizer()->inactive()->create(), 'This account is not active.'],
    'removed' => [fn (): User => tap(User::factory()->organizer()->create())->delete(), 'This account is not active.'],
    'must change password' => [fn (): User => User::factory()->publication()->mustChangePassword()->create(), 'This account must change its password before it can be viewed as.'],
]);

it('refuses the start when the audit row cannot be written', function (): void {
    $superAdmin = User::factory()->superAdmin()->create();
    $tabulator = User::factory()->tabulator()->create();
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    expect(fn () => app(StartImpersonationAction::class)->execute($superAdmin->toActorData(), new AccountTargetData($tabulator->id)))
        ->toThrow(RuntimeException::class, 'The audit log is unavailable.');
});
