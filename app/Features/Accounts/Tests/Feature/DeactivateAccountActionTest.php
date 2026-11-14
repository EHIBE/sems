<?php

declare(strict_types=1);

use App\Features\Accounts\Actions\DeactivateAccountAction;
use App\Features\Accounts\Actions\ReactivateAccountAction;
use App\Features\Accounts\DTOs\AccountTargetData;
use App\Features\Accounts\Exceptions\ForbiddenAccountOperationException;
use App\Features\Accounts\Models\User;
use App\Features\Accounts\Tests\Support\AccountsTestSupport as Support;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\Role;
use Filament\Panel;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

it('deactivates a volunteer and ends every token and session at once', function (Role $role): void {
    $actor = Support::userWithRole($role);
    $volunteer = User::factory()->volunteer()->create(['username' => 'vic']);
    $bystander = User::factory()->volunteer()->create();
    $phone = Support::token($volunteer);
    Support::token($volunteer);
    $bystanderToken = Support::token($bystander);
    Support::startSession($volunteer);
    Support::startSession($bystander);

    app(DeactivateAccountAction::class)->execute($actor->toActorData(), new AccountTargetData($volunteer->id, 'Left the committee'));

    expect($volunteer->refresh()->active)->toBeFalse()
        ->and($volunteer->tokens()->count())->toBe(0)
        ->and(Support::sessionCount($volunteer))->toBe(0)
        ->and(Support::sessionCount($bystander))->toBe(1);

    Support::get('/api/v1/me', $phone)->assertUnauthorized();
    Support::get('/api/v1/me', $bystanderToken)->assertOk();
    Support::post('/api/v1/auth/volunteer/login', ['username' => 'vic', 'password' => 'password'])->assertUnauthorized();
})->with([
    'tabulator' => [Role::Tabulator],
    'admin' => [Role::Admin],
]);

it('lets a admin deactivate a staff account and closes the panel to it', function (): void {
    $admin = Support::userWithRole(Role::Admin);
    $organizer = User::factory()->organizer()->create();
    Support::startSession($organizer);

    app(DeactivateAccountAction::class)->execute($admin->toActorData(), new AccountTargetData($organizer->id));

    $panel = Panel::make()->id('organizer');

    expect($organizer->refresh()->active)->toBeFalse()
        ->and(Support::sessionCount($organizer))->toBe(0)
        ->and($organizer->canAccessPanel($panel))->toBeFalse();
});

it('records the deactivation with the reason', function (): void {
    $officer = Support::userWithRole(Role::Tabulator);
    $volunteer = User::factory()->volunteer()->create();

    app(DeactivateAccountAction::class)->execute($officer->toActorData(), new AccountTargetData($volunteer->id, 'Left the committee'));

    $rows = Support::audit('account.deactivated');

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['actor_id'])->toBe($officer->id)
        ->and($rows[0]['subject_id'])->toBe($volunteer->id)
        ->and($rows[0]['before'])->toBe(['active' => true])
        ->and($rows[0]['after'])->toBe(['active' => false])
        ->and($rows[0]['reason'])->toBe('Left the committee');
});

it('refuses the roles that may not deactivate the account and audits the denial', function (Role $actorRole, Role $targetRole): void {
    $actor = Support::userWithRole($actorRole);
    $target = Support::userWithRole($targetRole);
    Support::token($target);

    expect(fn () => app(DeactivateAccountAction::class)->execute($actor->toActorData(), new AccountTargetData($target->id)))
        ->toThrow(AuthorizationException::class);

    expect($target->refresh()->active)->toBeTrue()
        ->and($target->tokens()->count())->toBe(1)
        ->and(Support::audit('auth.denied'))->toHaveCount(1)
        ->and(Support::audit('account.deactivated'))->toBe([]);
})->with([
    'tabulator on staff' => [Role::Tabulator, Role::Organizer],
    'tabulator on admin' => [Role::Tabulator, Role::Admin],
    'tabulator on super admin' => [Role::Tabulator, Role::SuperAdmin],
    'organizer on volunteer' => [Role::Organizer, Role::Volunteer],
    'publication staff on volunteer' => [Role::Publication, Role::Volunteer],
    'volunteer on volunteer' => [Role::Volunteer, Role::Volunteer],
    'organizer on staff' => [Role::Organizer, Role::Publication],
]);

it('refuses to deactivate the own account', function (): void {
    $admin = Support::userWithRole(Role::Admin);

    expect(fn () => app(DeactivateAccountAction::class)->execute($admin->toActorData(), new AccountTargetData($admin->id)))
        ->toThrow(ForbiddenAccountOperationException::class, 'You cannot deactivate your own account.');

    expect($admin->refresh()->active)->toBeTrue()
        ->and(Support::audit('auth.denied'))->toHaveCount(1);
});

it('does nothing for an account that is already inactive', function (): void {
    $officer = Support::userWithRole(Role::Tabulator);
    $volunteer = User::factory()->volunteer()->inactive()->create();

    app(DeactivateAccountAction::class)->execute($officer->toActorData(), new AccountTargetData($volunteer->id));

    expect(Support::audit('account.deactivated'))->toBe([]);
});

it('does not find an account that does not exist', function (): void {
    $officer = Support::userWithRole(Role::Tabulator);

    expect(fn () => app(DeactivateAccountAction::class)->execute($officer->toActorData(), new AccountTargetData($officer->id + 1)))
        ->toThrow(ModelNotFoundException::class);
});

it('keeps the account active when the audit row cannot be written', function (): void {
    $officer = Support::userWithRole(Role::Tabulator);
    $volunteer = User::factory()->volunteer()->create();
    Support::token($volunteer);
    Support::startSession($volunteer);

    app()->instance(AuditRecorder::class, new class implements AuditRecorder
    {
        public function execute(AuditEntryData $entry): void
        {
            throw new RuntimeException('audit store is down');
        }
    });

    expect(fn () => app(DeactivateAccountAction::class)->execute($officer->toActorData(), new AccountTargetData($volunteer->id)))
        ->toThrow(RuntimeException::class);

    expect($volunteer->refresh()->active)->toBeTrue()
        ->and($volunteer->tokens()->count())->toBe(1)
        ->and(Support::sessionCount($volunteer))->toBe(1);
});

it('reactivates an inactive account so the volunteer can sign in again', function (Role $role): void {
    $actor = Support::userWithRole($role);
    $volunteer = User::factory()->volunteer()->inactive()->create(['username' => 'vic']);

    app(ReactivateAccountAction::class)->execute($actor->toActorData(), new AccountTargetData($volunteer->id, 'Back for the finals'));

    expect($volunteer->refresh()->active)->toBeTrue();

    Support::post('/api/v1/auth/volunteer/login', ['username' => 'vic', 'password' => 'password'])->assertOk();

    $rows = Support::audit('account.updated');

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['before'])->toBe(['active' => false])
        ->and($rows[0]['after'])->toBe(['active' => true])
        ->and($rows[0]['reason'])->toBe('Back for the finals');
})->with([
    'tabulator' => [Role::Tabulator],
    'admin' => [Role::Admin],
]);

it('refuses reactivation by roles that may not manage the account', function (Role $actorRole, Role $targetRole): void {
    $actor = Support::userWithRole($actorRole);
    $target = User::factory()->state(['role' => $targetRole, 'active' => false])->create();

    expect(fn () => app(ReactivateAccountAction::class)->execute($actor->toActorData(), new AccountTargetData($target->id)))
        ->toThrow(AuthorizationException::class);

    expect($target->refresh()->active)->toBeFalse()
        ->and(Support::audit('auth.denied'))->toHaveCount(1);
})->with([
    'tabulator on staff' => [Role::Tabulator, Role::Organizer],
    'organizer on volunteer' => [Role::Organizer, Role::Volunteer],
    'publication staff on volunteer' => [Role::Publication, Role::Volunteer],
    'volunteer on volunteer' => [Role::Volunteer, Role::Volunteer],
]);

it('does nothing when the account is already active', function (): void {
    $officer = Support::userWithRole(Role::Tabulator);
    $volunteer = User::factory()->volunteer()->create();

    app(ReactivateAccountAction::class)->execute($officer->toActorData(), new AccountTargetData($volunteer->id));

    expect(Support::audit('account.updated'))->toBe([]);
});
