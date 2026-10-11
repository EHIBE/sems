<?php

declare(strict_types=1);

use App\Features\Events\Api\Controllers\ListVolunteerAssignmentsController;
use App\Shared\Authorization\TokenAbilities;
use App\Shared\Http\Middleware\EnsurePasswordChanged;
use App\Shared\Http\RateLimiters;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

Route::middleware([
    'auth:sanctum',
    CheckAbilities::class.':'.TokenAbilities::VOLUNTEER,
    EnsurePasswordChanged::class,
    'throttle:'.RateLimiters::API_READ,
])->group(function (): void {
    Route::get('volunteer/assignments', ListVolunteerAssignmentsController::class)
        ->name('api.volunteer.assignments');
});
