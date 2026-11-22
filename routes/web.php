<?php

declare(strict_types=1);

use App\Shared\Http\PwaShellController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::withoutMiddleware([
    EncryptCookies::class,
    AddQueuedCookiesToResponse::class,
    StartSession::class,
    ShareErrorsFromSession::class,
    PreventRequestForgery::class,
])->group(function (): void {
    foreach (['volunteer', 'judge'] as $app) {
        Route::get('/'.$app.'/{path?}', PwaShellController::class)
            ->where('path', '.*')
            ->defaults('app', $app)
            ->name('pwa.'.$app);
    }
});

Route::get('{path}', static fn (): never => abort(404))
    ->where('path', '(?!api/|staff/|broadcasting/).+')
    ->fallback();
