<?php

declare(strict_types=1);

namespace App\Shared\Http;

use Closure;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

final class PublicPageRouteGroup
{
    public const string CACHE_HEADERS = 'cache.headers:public;max_age=15;stale_while_revalidate=60';

    public const array WITHOUT_MIDDLEWARE = [
        EncryptCookies::class,
        AddQueuedCookiesToResponse::class,
        StartSession::class,
        ShareErrorsFromSession::class,
        PreventRequestForgery::class,
    ];

    public static function register(Closure $routes): void
    {
        Route::middleware(['web', self::CACHE_HEADERS])
            ->withoutMiddleware(self::WITHOUT_MIDDLEWARE)
            ->group($routes);
    }
}
