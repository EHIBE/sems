<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

use function Pest\Stressless\stress;

uses(TestCase::class);

const STRESS_HOST = 'https://scoring-and-event-monitoring-system.test';

const STRESS_SECONDS = 10;

const STRESS_LIMITED_SECONDS = 5;

const STRESS_PUBLIC_VIEWERS = 50;

const STRESS_VOLUNTEER = 'volunteer1';

function stressVolunteerPassword(): string
{
    $password = config('sems.local_accounts.password');

    return is_string($password) ? $password : '';
}

it('serves a public page that has no rate limit to many viewers at once without a failure', function (string $path): void {
    $result = stress(STRESS_HOST.$path)->concurrently(STRESS_PUBLIC_VIEWERS)->for(STRESS_SECONDS)->seconds()->verbosely()->run();

    expect($result->requests()->count())->toBeGreaterThan(0);
    expect($result->requests()->failed()->count())->toBe(0);
})->with(['/', '/board/standings.json']);

it('serves a rate limited public read to one client within its limit without a failure', function (string $path): void {
    $result = stress(STRESS_HOST.$path)->for(STRESS_LIMITED_SECONDS)->seconds()->verbosely()->run();

    expect($result->requests()->count())->toBeGreaterThan(0);
    expect($result->requests()->failed()->count())->toBe(0);
})->with(['/api/v1/public/standings', '/api/v1/branding']);

it('serves the volunteer reads to one signed-in volunteer within the limit without a failure', function (string $path): void {
    $token = Http::acceptJson()->post(STRESS_HOST.'/api/v1/auth/volunteer/login', ['username' => STRESS_VOLUNTEER, 'password' => stressVolunteerPassword()])->throw()->json('token');
    $headers = ['Authorization' => 'Bearer '.(is_string($token) ? $token : ''), 'Accept' => 'application/json'];

    try {
        $result = stress(STRESS_HOST.$path)->headers($headers)->for(STRESS_LIMITED_SECONDS)->seconds()->verbosely()->run();
    } finally {
        Http::withHeaders($headers)->post(STRESS_HOST.'/api/v1/auth/logout');
    }

    expect($result->requests()->count())->toBeGreaterThan(0);
    expect($result->requests()->failed()->count())->toBe(0);
})->with(['/api/v1/me', '/api/v1/volunteer/assignments', '/api/v1/volunteer/results'])
    ->skip(fn (): bool => stressVolunteerPassword() === '', 'Set SEMS_LOCAL_ACCOUNTS_PASSWORD in the shell to sign in as '.STRESS_VOLUNTEER.'.');
