<?php

declare(strict_types=1);

use App\Providers\AppServiceProvider;

use function Pest\Laravel\get;

function bootWithAppUrl(string $appUrl): void
{
    config(['app.url' => $appUrl]);

    new AppServiceProvider(app())->boot();
}

it('generates https urls when APP_URL is https, even on a plain http request', function (): void {
    bootWithAppUrl('https://test.sems.example');

    expect(url('/'))->toStartWith('https://')
        ->and(route('filament.admin.auth.login'))->toStartWith('https://')
        ->and(asset('favicon.ico'))->toStartWith('https://');

    $html = (string) get('http://localhost/admin/login')->assertOk()->getContent();

    expect($html)->toMatch('#src="https://[^"]*/livewire[^"]*\.js#');
    expect(str_contains($html, 'src="http://'))->toBeFalse();
});

it('keeps http urls when APP_URL is http', function (): void {
    bootWithAppUrl('http://localhost');

    expect(url('/'))->toBe('http://localhost')
        ->and(route('filament.admin.auth.login'))->toStartWith('http://localhost/');
});
