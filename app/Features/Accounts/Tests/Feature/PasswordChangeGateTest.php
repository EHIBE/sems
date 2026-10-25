<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Accounts\Tests\Support\AccountsTestSupport as Support;
use App\Shared\Http\Middleware\EnsurePasswordChanged;
use Illuminate\Support\Facades\Route;

beforeEach(function (): void {
    Route::middleware(['api', 'auth:sanctum', EnsurePasswordChanged::class])
        ->get('api/v1/probe/guarded', fn (): array => ['ok' => true]);
});

it('blocks every other authenticated route until the password is changed', function (): void {
    $volunteer = User::factory()->volunteer()->mustChangePassword()->create();

    Support::get('/api/v1/probe/guarded', Support::token($volunteer))
        ->assertForbidden()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://sems.example/problems/forbidden')
        ->assertJsonPath('detail', 'password-change-required');
});

it('lets the volunteer read the profile, change the password and sign out', function (): void {
    $volunteer = User::factory()->volunteer()->mustChangePassword()->create();
    $token = Support::token($volunteer);

    Support::get('/api/v1/me', $token)->assertOk();
    Support::post('/api/v1/me/password', ['current_password' => 'password', 'password' => Support::STRONG_PASSWORD], $token)->assertNoContent();
    Support::get('/api/v1/probe/guarded', $token)->assertOk();
    Support::post('/api/v1/auth/logout', [], $token)->assertNoContent();
});

it('does not block a volunteer who already changed the password', function (): void {
    $volunteer = User::factory()->volunteer()->create();

    Support::get('/api/v1/probe/guarded', Support::token($volunteer))->assertOk();
});
