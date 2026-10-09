<?php

declare(strict_types=1);

use App\Shared\Http\RateLimiters;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\postJson;
use function Pest\Laravel\withHeaders;
use function Pest\Laravel\withServerVariables;

beforeEach(function (): void {
    Route::middleware(['api', 'throttle:'.RateLimiters::LOGIN])
        ->post('api/v1/probe/login', fn (): array => ['ok' => true]);

    Route::middleware(['api', 'throttle:'.RateLimiters::API_WRITE])
        ->post('api/v1/probe/write', fn (): array => ['ok' => true]);

    Route::middleware(['api', 'throttle:'.RateLimiters::API_READ])
        ->get('api/v1/probe/read', fn (): array => ['ok' => true]);
});

it('limits login attempts to five a minute and answers with a problem document', function (): void {
    foreach (range(1, 5) as $attempt) {
        postJson('/api/v1/probe/login', ['username' => 'vic'])->assertOk();
    }

    postJson('/api/v1/probe/login', ['username' => 'vic'])
        ->assertStatus(429)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://uss.example/problems/rate-limited')
        ->assertHeader('Retry-After');
});

it('keeps counting a username across addresses', function (): void {
    foreach (range(1, 5) as $attempt) {
        withServerVariables(['REMOTE_ADDR' => '10.0.0.'.$attempt])
            ->postJson('/api/v1/probe/login', ['username' => 'Vic'])
            ->assertOk();
    }

    withServerVariables(['REMOTE_ADDR' => '10.0.0.99'])
        ->postJson('/api/v1/probe/login', ['username' => 'vic'])
        ->assertStatus(429);
});

it('counts writes and reads per bearer token', function (): void {
    config(['uss.rate_limits.write_per_minute' => 2, 'uss.rate_limits.read_per_minute' => 3]);

    foreach (range(1, 2) as $attempt) {
        withHeaders(['Authorization' => 'Bearer token-a'])->postJson('/api/v1/probe/write')->assertOk();
    }

    withHeaders(['Authorization' => 'Bearer token-a'])->postJson('/api/v1/probe/write')->assertStatus(429);
    withHeaders(['Authorization' => 'Bearer token-b'])->postJson('/api/v1/probe/write')->assertOk();

    foreach (range(1, 3) as $attempt) {
        withHeaders(['Authorization' => 'Bearer token-a'])->getJson('/api/v1/probe/read')->assertOk();
    }

    withHeaders(['Authorization' => 'Bearer token-a'])->getJson('/api/v1/probe/read')->assertStatus(429);
    withHeaders(['Authorization' => 'Bearer token-b'])->getJson('/api/v1/probe/read')->assertOk();
});
