<?php

declare(strict_types=1);

use App\Features\PublicRanking\Api\Controllers\BoardStandingsController;
use App\Features\PublicRanking\Api\Controllers\RankingPageController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::get('/board/standings.json', BoardStandingsController::class)->name('board.standings');

Route::middleware(['web', 'cache.headers:public;max_age=15;stale_while_revalidate=60'])
    ->withoutMiddleware([
        EncryptCookies::class,
        AddQueuedCookiesToResponse::class,
        StartSession::class,
        ShareErrorsFromSession::class,
        PreventRequestForgery::class,
    ])
    ->group(function (): void {
        Route::get('/', RankingPageController::class)->name('home');
    });
