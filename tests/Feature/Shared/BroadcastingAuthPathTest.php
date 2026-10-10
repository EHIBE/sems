<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

it('keeps the path the apps authorise realtime channels on equal to the registered framework route', function (): void {
    $source = file_get_contents(base_path('frontend/packages/api-client/src/broadcasting.ts'));

    expect($source)->toBeString();
    expect(preg_match("/BROADCASTING_AUTH_PATH\\s*=\\s*'([^']+)'/", (string) $source, $matches))->toBe(1);

    $paths = [];

    foreach (Route::getRoutes()->getRoutes() as $route) {
        if (in_array('POST', $route->methods(), true)) {
            $paths['/'.ltrim($route->uri(), '/')] = true;
        }
    }

    expect($paths)->toHaveKey($matches[1] ?? '');
});
