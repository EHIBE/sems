<?php

declare(strict_types=1);

namespace App\Shared\Http;

use Illuminate\Support\Facades\Route;

final class ApiRouteGroup
{
    public const string PREFIX = 'api/v1';

    /**
     * @param  array<int, string>  $middleware
     */
    public static function register(string $routesFile, array $middleware = []): void
    {
        Route::prefix(self::PREFIX)
            ->middleware(['api', ...$middleware])
            ->group($routesFile);
    }
}
