<?php

declare(strict_types=1);

use App\Features\Accounts\Api\Controllers\ChangePasswordController;
use App\Features\Accounts\Api\Controllers\LoginVolunteerController;
use App\Features\Accounts\Api\Controllers\LogoutController;
use App\Features\Accounts\Api\Controllers\ShowProfileController;
use App\Shared\Authorization\TokenAbilities;
use App\Shared\Http\RateLimiters;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

Route::post('auth/volunteer/login', LoginVolunteerController::class)
    ->middleware('throttle:'.RateLimiters::LOGIN)
    ->name('api.auth.volunteer.login');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('auth/logout', LogoutController::class)
        ->middleware('throttle:'.RateLimiters::API_WRITE)
        ->name('api.auth.logout');

    Route::get('me', ShowProfileController::class)
        ->middleware('throttle:'.RateLimiters::API_READ)
        ->name('api.me');

    Route::post('me/password', ChangePasswordController::class)
        ->middleware([CheckAbilities::class.':'.TokenAbilities::VOLUNTEER, 'throttle:'.RateLimiters::API_WRITE])
        ->name('api.me.password');
});
