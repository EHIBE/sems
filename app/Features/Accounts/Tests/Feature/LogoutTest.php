<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Accounts\Tests\Support\AccountsTestSupport as Support;

use function Pest\Laravel\assertDatabaseCount;

it('revokes the token that made the call and keeps the other tokens of the volunteer', function (): void {
    $volunteer = User::factory()->volunteer()->create();
    $phone = Support::token($volunteer);
    $tablet = Support::token($volunteer);

    Support::post('/api/v1/auth/logout', [], $phone)->assertNoContent();

    Support::get('/api/v1/me', $phone)->assertUnauthorized();
    Support::get('/api/v1/me', $tablet)->assertOk();
    expect($volunteer->tokens()->count())->toBe(1);
});

it('answers a second logout with the same token as unauthenticated', function (): void {
    $token = Support::token(User::factory()->volunteer()->create());

    Support::post('/api/v1/auth/logout', [], $token)->assertNoContent();
    Support::post('/api/v1/auth/logout', [], $token)->assertUnauthorized();
});

it('requires a token', function (): void {
    Support::post('/api/v1/auth/logout')
        ->assertUnauthorized()
        ->assertHeader('Content-Type', 'application/problem+json');
});

it('lets a volunteer who must still change the password sign out', function (): void {
    $volunteer = User::factory()->volunteer()->mustChangePassword()->create();

    Support::post('/api/v1/auth/logout', [], Support::token($volunteer))->assertNoContent();

    assertDatabaseCount('personal_access_tokens', 0);
});
