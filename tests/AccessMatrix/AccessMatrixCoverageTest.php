<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Tests\AccessMatrix\AccessMatrix;
use Tests\AccessMatrix\MatrixRow;
use Tests\AccessMatrix\ProtectedSurface;

it('lists every privileged action ability in the access matrix', function (): void {
    $required = ProtectedSurface::abilities(base_path('app/Features'), 'App\\Features');

    expect(ProtectedSurface::missing($required, AccessMatrix::abilities()))->toBe([]);
});

it('lists every authenticated api route in the access matrix', function (): void {
    expect(ProtectedSurface::missing(ProtectedSurface::authenticatedRouteNames(), AccessMatrix::routes()))->toBe([]);
});

it('only allows actors the matrix knows about', function (): void {
    $allowedActors = array_merge([], ...array_map(fn (MatrixRow $row): array => $row->allowed, AccessMatrix::rows()));

    expect(array_values(array_diff($allowedActors, AccessMatrix::ACTORS)))->toBe([]);
});

it('finds a privileged action that is missing from the matrix', function (): void {
    $found = ProtectedSurface::abilities(base_path('tests/Fixtures/AccessMatrix'), 'Tests\\Fixtures\\AccessMatrix');

    expect($found)->toBe(['fixture.act'])
        ->and(ProtectedSurface::missing($found, AccessMatrix::abilities()))->toBe(['fixture.act']);
});

it('finds an authenticated route that is missing from the matrix', function (): void {
    Route::middleware(['api', 'auth:sanctum'])->get('api/v1/probe/protected', fn (): string => 'ok')->name('probe.protected');

    $names = ProtectedSurface::authenticatedRouteNames();

    expect($names)->toContain('probe.protected')
        ->and(ProtectedSurface::missing($names, AccessMatrix::routes()))->toContain('probe.protected');
});
