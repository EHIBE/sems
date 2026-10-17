<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Accounts\Tests\Support\AccountsTestSupport as Support;
use Illuminate\Validation\Rules\Password;

afterEach(function (): void {
    Password::defaults(static fn (): ?Password => null);
});

it('changes the password, clears the flag and revokes every other token', function (): void {
    $volunteer = User::factory()->volunteer()->mustChangePassword()->create();
    $current = Support::token($volunteer);
    $other = Support::token($volunteer);

    Support::post('/api/v1/me/password', ['current_password' => 'password', 'password' => Support::STRONG_PASSWORD], $current)
        ->assertNoContent();

    $volunteer->refresh();

    expect($volunteer->must_change_password)->toBeFalse()
        ->and(Support::passwordMatches($volunteer, Support::STRONG_PASSWORD))->toBeTrue()
        ->and(Support::passwordMatches($volunteer, 'password'))->toBeFalse()
        ->and($volunteer->tokens()->count())->toBe(1);

    Support::get('/api/v1/me', $current)->assertOk()->assertJsonPath('must_change_password', false);
    Support::get('/api/v1/me', $other)->assertUnauthorized();
});

it('lets the volunteer sign in with the new password only', function (): void {
    $volunteer = User::factory()->volunteer()->create(['username' => 'vic']);

    Support::post('/api/v1/me/password', ['current_password' => 'password', 'password' => Support::STRONG_PASSWORD], Support::token($volunteer))
        ->assertNoContent();

    Support::post('/api/v1/auth/volunteer/login', ['username' => 'vic', 'password' => 'password'])->assertUnauthorized();
    Support::post('/api/v1/auth/volunteer/login', ['username' => 'vic', 'password' => Support::STRONG_PASSWORD])->assertOk();
});

it('refuses a wrong current password without changing anything', function (): void {
    $volunteer = User::factory()->volunteer()->mustChangePassword()->create();
    $token = Support::token($volunteer);
    $other = Support::token($volunteer);

    Support::post('/api/v1/me/password', ['current_password' => 'not-it', 'password' => Support::STRONG_PASSWORD], $token)
        ->assertUnprocessable()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://sems.example/problems/validation-failed')
        ->assertJsonValidationErrors(['current_password']);

    $volunteer->refresh();

    expect($volunteer->must_change_password)->toBeTrue()
        ->and(Support::passwordMatches($volunteer, 'password'))->toBeTrue()
        ->and($volunteer->tokens()->count())->toBe(2);
    Support::get('/api/v1/me', $other)->assertOk();
});

it('refuses a new password that equals the current one', function (): void {
    $volunteer = User::factory()->volunteer()->mustChangePassword()->create();

    Support::post('/api/v1/me/password', ['current_password' => 'password', 'password' => 'password'], Support::token($volunteer))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['password']);

    expect($volunteer->refresh()->must_change_password)->toBeTrue();
});

it('applies the configured password rule to the new password', function (): void {
    Password::defaults(static fn (): Password => Password::min(12)->mixedCase()->letters()->numbers()->symbols());
    $volunteer = User::factory()->volunteer()->create();
    $token = Support::token($volunteer);

    foreach (['short1A!', 'alllowercase1234!', 'ALLUPPERCASE1234!', 'NoDigitsHere!!!!', 'NoSymbolsHere1234'] as $weak) {
        Support::post('/api/v1/me/password', ['current_password' => 'password', 'password' => $weak], $token)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);
    }

    Support::post('/api/v1/me/password', ['current_password' => 'password', 'password' => Support::STRONG_PASSWORD], $token)->assertNoContent();
});

it('rejects missing, non-string and oversized input', function (array $payload): void {
    /** @var array<string, mixed> $payload */
    $token = Support::token(User::factory()->volunteer()->create());

    Support::post('/api/v1/me/password', $payload, $token)
        ->assertUnprocessable()
        ->assertJsonPath('type', 'https://sems.example/problems/validation-failed');
})->with([
    'empty' => [[]],
    'arrays' => [['current_password' => ['x'], 'password' => ['y']]],
    'too long' => [['current_password' => 'password', 'password' => str_repeat('a', 256)]],
]);

it('requires a volunteer token', function (): void {
    $volunteer = User::factory()->volunteer()->create();
    $payload = ['current_password' => 'password', 'password' => Support::STRONG_PASSWORD];

    Support::post('/api/v1/me/password', $payload)->assertUnauthorized();
    Support::post('/api/v1/me/password', $payload, Support::token($volunteer, ['judge:event:1']))
        ->assertForbidden()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://sems.example/problems/forbidden');

    expect(Support::passwordMatches($volunteer, 'password'))->toBeTrue();
});

it('records the change in the audit log without any password', function (): void {
    $volunteer = User::factory()->volunteer()->mustChangePassword()->create();

    Support::post('/api/v1/me/password', ['current_password' => 'password', 'password' => Support::STRONG_PASSWORD], Support::token($volunteer))
        ->assertNoContent();

    $rows = Support::audit('account.updated');

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['actor_id'])->toBe($volunteer->id)
        ->and($rows[0]['subject_id'])->toBe($volunteer->id)
        ->and($rows[0]['before'])->toBe(['must_change_password' => true])
        ->and($rows[0]['after'])->toBe(['password_changed' => true, 'must_change_password' => false])
        ->and(Support::everythingAudited())->not->toContain(Support::STRONG_PASSWORD);
});
