<?php

declare(strict_types=1);

use App\Features\PublicRanking\Api\Controllers\BoardStandingsController;
use App\Features\PublicRanking\Api\Controllers\RankingPageController;
use App\Features\PublicRanking\Api\Controllers\ShowSlideImageController;
use App\Features\PublicRanking\DTOs\SlideData;
use App\Shared\Http\PublicPageRouteGroup;
use Illuminate\Support\Facades\Route;

Route::get('/board/standings.json', BoardStandingsController::class)->name('board.standings');

PublicPageRouteGroup::register(function (): void {
    Route::get('/', RankingPageController::class)->name('home');
});

Route::middleware('web')
    ->withoutMiddleware(PublicPageRouteGroup::WITHOUT_MIDDLEWARE)
    ->group(function (): void {
        Route::get('/slides/{file}', ShowSlideImageController::class)
            ->where('file', '[A-Za-z0-9]{40}\.(png|jpg|webp)')
            ->name(SlideData::IMAGE_ROUTE);
    });
