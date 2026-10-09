<?php

declare(strict_types=1);

use App\Features\Submissions\Api\Controllers\AttachForfeitPhotoController;
use App\Features\Submissions\Api\Controllers\AttachPhotoController;
use App\Features\Submissions\Api\Controllers\EditResultController;
use App\Features\Submissions\Api\Controllers\ListVolunteerResultsController;
use App\Features\Submissions\Api\Controllers\ReportForfeitController;
use App\Features\Submissions\Api\Controllers\ShowAttachmentController;
use App\Features\Submissions\Api\Controllers\ShowVolunteerEventController;
use App\Features\Submissions\Api\Controllers\SubmitResultController;
use App\Features\Submissions\Api\Middleware\EnforceIdempotency;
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
    Route::middleware('throttle:'.RateLimiters::API_READ)->group(function (): void {
        Route::get('volunteer/results', ListVolunteerResultsController::class)
            ->name('api.volunteer.results.index');

        Route::get('volunteer/events/{event}', ShowVolunteerEventController::class)
            ->whereNumber('event')
            ->name('api.volunteer.events.show');

        Route::get('attachments/{attachment}', ShowAttachmentController::class)
            ->whereNumber('attachment')
            ->name('api.attachments.show');
    });

    Route::middleware('throttle:'.RateLimiters::API_WRITE)->group(function (): void {
        Route::put('volunteer/results/{version}', EditResultController::class)
            ->whereNumber('version')
            ->name('api.volunteer.results.update');

        Route::middleware(EnforceIdempotency::class)->group(function (): void {
            Route::post('volunteer/events/{event}/results', SubmitResultController::class)
                ->whereNumber('event')
                ->name('api.volunteer.results.store');

            Route::post('volunteer/results/{version}/attachments', AttachPhotoController::class)
                ->whereNumber('version')
                ->name('api.volunteer.results.attachments.store');

            Route::post('volunteer/events/{event}/forfeit-reports', ReportForfeitController::class)
                ->whereNumber('event')
                ->name('api.volunteer.forfeit-reports.store');

            Route::post('volunteer/forfeit-reports/{report}/attachments', AttachForfeitPhotoController::class)
                ->whereNumber('report')
                ->name('api.volunteer.forfeit-reports.attachments.store');
        });
    });
});
