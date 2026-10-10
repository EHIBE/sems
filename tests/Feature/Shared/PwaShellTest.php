<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;

use function Pest\Laravel\get;

function pwaTestDirectory(): string
{
    return storage_path('framework/testing/pwa-public');
}

beforeEach(function (): void {
    File::deleteDirectory(pwaTestDirectory());
    File::ensureDirectoryExists(pwaTestDirectory().'/volunteer');
    File::put(pwaTestDirectory().'/volunteer/index.html', '<html><body>volunteer shell</body></html>');
    app()->usePublicPath(pwaTestDirectory());
});

afterEach(function (): void {
    File::deleteDirectory(pwaTestDirectory());
});

it('serves the volunteer shell at /volunteer and at a deep link without index.html', function (): void {
    get('/volunteer')->assertOk()->assertHeader('Content-Type', 'text/html; charset=utf-8');
    get('/volunteer/results/12')->assertOk();
});

it('answers 404 when an app has not been built', function (): void {
    get('/judge')->assertNotFound();
});

it('sets no cookie on the shell', function (): void {
    get('/volunteer')->assertHeaderMissing('Set-Cookie');
});
