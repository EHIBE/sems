<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

it('sets the baseline security headers on every response', function (): void {
    get('/')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()')
        ->assertHeaderMissing('Strict-Transport-Security');
});

it('sends a strict report-only policy for the public pages', function (string $path): void {
    $response = get($path);
    $policy = (string) $response->headers->get('Content-Security-Policy-Report-Only');

    $response->assertHeader('X-Frame-Options', 'DENY');
    expect($policy)->toContain("script-src 'self'")
        ->and($policy)->toContain("frame-ancestors 'none'")
        ->and(str_contains($policy, 'unsafe-eval'))->toBeFalse();
})->with(['standings' => '/', 'schedule' => '/schedule']);

it('allows what the panels need in their own policy', function (): void {
    $policy = (string) get('/admin/login')->headers->get('Content-Security-Policy-Report-Only');

    expect($policy)->toContain("'unsafe-eval'")
        ->and($policy)->toContain("frame-ancestors 'none'");
});

it('denies everything for api responses', function (): void {
    Route::middleware('api')->get('api/v1/probe/headers', fn (): array => ['ok' => true]);

    $policy = (string) getJson('/api/v1/probe/headers')->headers->get('Content-Security-Policy-Report-Only');

    expect($policy)->toStartWith("default-src 'none'");
});

it('enforces the policy when report-only is switched off', function (): void {
    config(['sems.security.csp_report_only' => false]);

    get('/')
        ->assertHeader('Content-Security-Policy')
        ->assertHeaderMissing('Content-Security-Policy-Report-Only');
});

it('adds strict transport security only over https', function (): void {
    get('https://localhost/')
        ->assertHeader('Strict-Transport-Security', 'max-age=15552000; includeSubDomains');
});

it('tags every response with a request id', function (): void {
    $first = (string) get('/')->headers->get('X-Request-Id');
    $second = (string) get('/')->headers->get('X-Request-Id');

    expect($first)->toMatch('/^[0-9a-f-]{36}$/')
        ->and($first === $second)->toBeFalse();
});
