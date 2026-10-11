<?php

declare(strict_types=1);

use App\Features\Health\Api\Controllers\ShowHealthController;
use Illuminate\Support\Facades\Route;

Route::get('health', ShowHealthController::class)->name('api.health');
