<?php

declare(strict_types=1);

use App\Features\PublicRanking\Api\Controllers\BoardStandingsController;
use App\Features\PublicRanking\Api\Controllers\RankingPageController;
use App\Shared\Http\PublicPageRouteGroup;
use Illuminate\Support\Facades\Route;

Route::get('/board/standings.json', BoardStandingsController::class)->name('board.standings');

PublicPageRouteGroup::register(function (): void {
    Route::get('/', RankingPageController::class)->name('home');
});
