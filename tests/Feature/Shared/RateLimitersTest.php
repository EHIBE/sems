<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Shared\Http\RateLimiters;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\postJson;
use function Pest\Laravel\withHeaders;
use function Pest\Laravel\withServerVariables;

beforeEach(function (): void {
    Route::middleware(['api', 'throttle:'.RateLimiters::API_READ])
        ->get('api/v1/probe/open', fn (): array => ['ok' => true]);

    Route::middleware(['api', 'throttle:'.RateLimiters::LOGIN])
        ->post('api/v1/probe/login', fn (): array => ['ok' => true]);

    Route::middleware(['api', 'auth:sanctum', 'throttle:'.RateLimiters::API_WRITE])
        ->post('api/v1/probe/write', fn (): array => ['ok' => true]);

    Route::middleware(['api', 'auth:sanctum', 'throttle:'.RateLimiters::API_READ])
        ->get('api/v1/probe/read', fn (): array => ['ok' => true]);
});

it('limits login attempts to five a minute and answers with a problem document', function (): void {
    foreach (range(1, 5) as $attempt) {
        postJson('/api/v1/probe/login', ['username' => 'vic'])->assertOk();
    }

    postJson('/api/v1/probe/login', ['username' => 'vic'])
        ->assertStatus(429)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://sems.example/problems/rate-limited')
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

it('keys a public route by address so rotating bearer tokens cannot dodge the limit', function (): void {
    config(['sems.rate_limits.read_per_minute' => 3]);

    foreach (range(1, 3) as $attempt) {
        withHeaders(['Authorization' => 'Bearer fake-'.$attempt])->getJson('/api/v1/probe/open')->assertOk();
    }

    withHeaders(['Authorization' => 'Bearer fake-another'])->getJson('/api/v1/probe/open')->assertStatus(429);
});

it('counts writes and reads per bearer token', function (): void {
    config(['sems.rate_limits.write_per_minute' => 2, 'sems.rate_limits.read_per_minute' => 3]);

    $user = User::factory()->volunteer()->createOne();
    $tokenA = $user->createToken('a', ['volunteer'])->plainTextToken;
    $tokenB = $user->createToken('b', ['volunteer'])->plainTextToken;

    foreach (range(1, 2) as $attempt) {
        withHeaders(['Authorization' => 'Bearer '.$tokenA.''])->postJson('/api/v1/probe/write')->assertOk();
    }

    withHeaders(['Authorization' => 'Bearer '.$tokenA.''])->postJson('/api/v1/probe/write')->assertStatus(429);
    withHeaders(['Authorization' => 'Bearer '.$tokenB.''])->postJson('/api/v1/probe/write')->assertOk();

    foreach (range(1, 3) as $attempt) {
        withHeaders(['Authorization' => 'Bearer '.$tokenA.''])->getJson('/api/v1/probe/read')->assertOk();
    }

    withHeaders(['Authorization' => 'Bearer '.$tokenA.''])->getJson('/api/v1/probe/read')->assertStatus(429);
    withHeaders(['Authorization' => 'Bearer '.$tokenB.''])->getJson('/api/v1/probe/read')->assertOk();
});
