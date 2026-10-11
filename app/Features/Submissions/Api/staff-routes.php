<?php

declare(strict_types=1);

use App\Features\Submissions\Api\Controllers\ShowAttachmentController;
use Illuminate\Support\Facades\Route;

Route::get('staff/attachments/{attachment}', ShowAttachmentController::class)
    ->whereNumber('attachment')
    ->name('staff.attachments.show');
