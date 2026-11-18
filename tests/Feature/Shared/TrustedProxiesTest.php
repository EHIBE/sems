<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\withHeaders;

const FORWARDED_HTTPS = [
    'X-Forwarded-Proto' => 'https',
    'X-Forwarded-Port' => '443',
    'X-Forwarded-For' => '198.51.100.7',
];

it('serves the livewire script, hsts and wss over https behind a trusted proxy', function (): void {
    config(['trustedproxy.proxies' => ['172.16.0.0/12']]);

    $response = withHeaders(FORWARDED_HTTPS)
        ->withServerVariables(['REMOTE_ADDR' => '172.17.0.1'])
        ->get('/admin/login');

    $response->assertOk()
        ->assertHeader('Strict-Transport-Security', 'max-age=15552000; includeSubDomains');

    $html = (string) $response->getContent();

    expect($html)->toMatch('#src="https://localhost/livewire[^"]*\.js#');
    expect(str_contains($html, 'http://localhost/livewire'))->toBeFalse();
    expect((string) $response->headers->get('Content-Security-Policy-Report-Only'))->toContain('wss://localhost');
});

it('keeps the real client address behind a trusted proxy', function (): void {
    config(['trustedproxy.proxies' => ['172.16.0.0/12']]);
    Route::get('probe/ip', fn (Request $request): string => (string) $request->ip());

    withHeaders(FORWARDED_HTTPS)
        ->withServerVariables(['REMOTE_ADDR' => '172.17.0.1'])
        ->get('/probe/ip')
        ->assertSee('198.51.100.7');
});

it('ignores forwarded headers from an address it does not trust', function (array $proxies): void {
    config(['trustedproxy.proxies' => $proxies]);
    Route::get('probe/ip', fn (Request $request): string => (string) $request->ip());

    $response = withHeaders(FORWARDED_HTTPS)
        ->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
        ->get('/probe/ip');

    $response->assertSee('203.0.113.9')
        ->assertHeaderMissing('Strict-Transport-Security');

    expect((string) $response->headers->get('Content-Security-Policy-Report-Only'))->toContain('ws://localhost:*');
})->with([
    'no proxy configured' => [[]],
    'a different proxy' => [['172.16.0.0/12']],
    'a wildcard entry' => [['*']],
]);

it('reads TRUSTED_PROXIES as a trimmed comma list and trusts nobody when it is empty', function (string $value, array $expected): void {
    $original = $_SERVER['TRUSTED_PROXIES'] ?? null;
    $_SERVER['TRUSTED_PROXIES'] = $value;

    try {
        expect(require config_path('trustedproxy.php'))->toBe(['proxies' => $expected]);
    } finally {
        if ($original === null) {
            unset($_SERVER['TRUSTED_PROXIES']);
        } else {
            $_SERVER['TRUSTED_PROXIES'] = $original;
        }
    }
})->with([
    'two entries with blanks' => [' 172.17.0.1 , ,10.0.0.0/8,', ['172.17.0.1', '10.0.0.0/8']],
    'empty' => ['', []],
]);
