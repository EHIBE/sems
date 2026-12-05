<?php

declare(strict_types=1);

use App\Features\Notifications\Api\Controllers\ShowPushKeyController;
use App\Features\Notifications\Api\Controllers\SubscribePushController;
use App\Features\Notifications\Api\Controllers\UnsubscribePushController;
use App\Shared\Authorization\TokenAbilities;
use App\Shared\Http\Middleware\EnsurePasswordChanged;
use App\Shared\Http\RateLimiters;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

Route::middleware([
    'auth:sanctum',
    CheckAbilities::class.':'.TokenAbilities::VOLUNTEER,
    EnsurePasswordChanged::class,
])->group(function (): void {
    Route::get('volunteer/push-key', ShowPushKeyController::class)
        ->middleware('throttle:'.RateLimiters::API_READ)
        ->name('api.volunteer.push-key.show');

    Route::middleware('throttle:'.RateLimiters::PUSH_SUBSCRIPTION)->group(function (): void {
        Route::post('volunteer/push-subscriptions', SubscribePushController::class)
            ->name('api.volunteer.push-subscriptions.store');

        Route::delete('volunteer/push-subscriptions', UnsubscribePushController::class)
            ->name('api.volunteer.push-subscriptions.destroy');
    });
});
