<?php

declare(strict_types=1);

use App\Features\PublicRanking\Api\Controllers\PublicStandingsController;
use Illuminate\Support\Facades\Route;

Route::get('public/standings', PublicStandingsController::class)->name('api.public.standings');
