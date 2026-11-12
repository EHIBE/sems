<?php

declare(strict_types=1);

use App\Features\Events\Api\Controllers\SchedulePageController;
use App\Shared\Http\PublicPageRouteGroup;
use Illuminate\Support\Facades\Route;

PublicPageRouteGroup::register(function (): void {
    Route::get('/schedule', SchedulePageController::class)->name('schedule');
});
