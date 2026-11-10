<?php

declare(strict_types=1);

use App\Features\Settings\Api\Controllers\ShowBrandingLogoController;
use App\Shared\Settings\Branding;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::middleware('web')
    ->withoutMiddleware([
        EncryptCookies::class,
        AddQueuedCookiesToResponse::class,
        StartSession::class,
        ShareErrorsFromSession::class,
        PreventRequestForgery::class,
    ])
    ->group(function (): void {
        Route::get('/branding/{file}', ShowBrandingLogoController::class)
            ->where('file', '[A-Za-z0-9]{40}\.(png|jpg|webp)')
            ->name(Branding::LOGO_ROUTE);
    });
