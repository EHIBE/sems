<?php

declare(strict_types=1);

use App\Features\Standings\Api\Controllers\ShowEvidencePhotoController;
use Illuminate\Support\Facades\Route;

Route::get('staff/evidence-photos/{photo}', ShowEvidencePhotoController::class)
    ->whereNumber('photo')
    ->name('staff.evidence-photos.show');
