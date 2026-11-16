<?php

declare(strict_types=1);

use App\Features\Accounts\Actions\ResetStaffPasswordAction;
use App\Features\Accounts\Actions\ResetVolunteerPasswordAction;
use App\Features\Accounts\DTOs\AccountTargetData;
use App\Features\Accounts\Models\User;
use App\Features\Accounts\Tests\Support\AccountsTestSupport as Support;
use App\Shared\Authorization\Role;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\Rules\Password;

it('resets a volunteer password so only the new one works, and ends every token and session', function (Role $role): void {
    $actor = Support::userWithRole($role);
    $volunteer = User::factory()->volunteer()->create(['username' => 'vic']);
    $bystander = User::factory()->volunteer()->create();
    $oldToken = Support::token($volunteer);
    $bystanderToken = Support::token($bystander);
    Support::startSession($volunteer);

    $created = app(ResetVolunteerPasswordAction::class)->execute($actor->toActorData(), new AccountTargetData($volunteer->id, 'Forgot it'));

    $volunteer->refresh();

    expect($created->userId)->toBe($volunteer->id)
        ->and($created->username)->toBe('vic')
        ->and(Support::passwordMatches($volunteer, $created->initialPassword))->toBeTrue()
        ->and(Support::passwordMatches($volunteer, 'password'))->toBeFalse()
        ->and($volunteer->must_change_password)->toBeTrue()
        ->and($volunteer->tokens()->count())->toBe(0)
        ->and(Support::sessionCount($volunteer))->toBe(0)
        ->and(validator(['password' => $created->initialPassword], ['password' => [Password::min(12)->mixedCase()->letters()->numbers()->symbols()]])->passes())->toBeTrue();

    Support::get('/api/v1/me', $oldToken)->assertUnauthorized();
    Support::get('/api/v1/me', $bystanderToken)->assertOk();
    Support::post('/api/v1/auth/volunteer/login', ['username' => 'vic', 'password' => $created->initialPassword])
        ->assertOk()
        ->assertJsonPath('user.must_change_password', true);
})->with([
    'tabulator' => [Role::Tabulator],
    'admin' => [Role::Admin],
]);

it('lets only a admin reset a staff password', function (): void {
    $admin = Support::userWithRole(Role::Admin);
    $organizer = User::factory()->organizer()->create();
    Support::startSession($organizer);

    $created = app(ResetStaffPasswordAction::class)->execute($admin->toActorData(), new AccountTargetData($organizer->id));

    expect(Support::passwordMatches($organizer, $created->initialPassword))->toBeTrue()
        ->and($organizer->refresh()->must_change_password)->toBeTrue()
        ->and(Support::sessionCount($organizer))->toBe(0);
});

it('refuses a staff password reset by every role except the admin', function (Role $role): void {
    $actor = Support::userWithRole($role);
    $organizer = User::factory()->organizer()->create();

    expect(fn () => app(ResetStaffPasswordAction::class)->execute($actor->toActorData(), new AccountTargetData($organizer->id)))
        ->toThrow(AuthorizationException::class);

    expect(Support::passwordMatches($organizer, 'password'))->toBeTrue()
        ->and(Support::audit('auth.denied'))->toHaveCount(1)
        ->and(Support::audit('auth.denied')[0]['reason'])->toBe('Denied accounts ability: resetPassword')
        ->and(Support::audit('account.password_reset'))->toBe([]);
})->with([
    'tabulator' => [Role::Tabulator],
    'organizer' => [Role::Organizer],
    'publication staff' => [Role::Publication],
    'volunteer' => [Role::Volunteer],
]);

it('refuses a volunteer password reset by the roles that may not manage volunteers', function (Role $role): void {
    $actor = Support::userWithRole($role);
    $volunteer = User::factory()->volunteer()->create();

    expect(fn () => app(ResetVolunteerPasswordAction::class)->execute($actor->toActorData(), new AccountTargetData($volunteer->id)))
        ->toThrow(AuthorizationException::class);

    expect(Support::passwordMatches($volunteer, 'password'))->toBeTrue()
        ->and(Support::audit('auth.denied'))->toHaveCount(1);
})->with([
    'organizer' => [Role::Organizer],
    'publication staff' => [Role::Publication],
    'volunteer' => [Role::Volunteer],
]);

it('keeps each reset action to its own kind of account', function (): void {
    $admin = Support::userWithRole(Role::Admin);
    $volunteer = User::factory()->volunteer()->create();
    $organizer = User::factory()->organizer()->create();

    expect(fn () => app(ResetStaffPasswordAction::class)->execute($admin->toActorData(), new AccountTargetData($volunteer->id)))
        ->toThrow(ModelNotFoundException::class)
        ->and(fn () => app(ResetVolunteerPasswordAction::class)->execute($admin->toActorData(), new AccountTargetData($organizer->id)))
        ->toThrow(ModelNotFoundException::class);

    expect(Support::passwordMatches($volunteer, 'password'))->toBeTrue()
        ->and(Support::passwordMatches($organizer, 'password'))->toBeTrue();
});

it('records the reset with the reason and never the password', function (): void {
    $officer = Support::userWithRole(Role::Tabulator);
    $volunteer = User::factory()->volunteer()->create();

    $created = app(ResetVolunteerPasswordAction::class)->execute($officer->toActorData(), new AccountTargetData($volunteer->id, 'Forgot it'));

    $rows = Support::audit('account.password_reset');

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['actor_id'])->toBe($officer->id)
        ->and($rows[0]['subject_id'])->toBe($volunteer->id)
        ->and($rows[0]['after'])->toBe(['must_change_password' => true])
        ->and($rows[0]['reason'])->toBe('Forgot it')
        ->and(Support::everythingAudited())->not->toContain($created->initialPassword);
});

it('issues a different password on every reset', function (): void {
    $officer = Support::userWithRole(Role::Tabulator);
    $volunteer = User::factory()->volunteer()->create();
    $action = app(ResetVolunteerPasswordAction::class);

    $first = $action->execute($officer->toActorData(), new AccountTargetData($volunteer->id));
    $second = $action->execute($officer->toActorData(), new AccountTargetData($volunteer->id));

    expect($first->initialPassword)->not->toBe($second->initialPassword)
        ->and(Support::passwordMatches($volunteer, $second->initialPassword))->toBeTrue()
        ->and(Support::passwordMatches($volunteer, $first->initialPassword))->toBeFalse();
});
