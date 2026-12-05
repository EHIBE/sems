<?php

declare(strict_types=1);

use App\Features\Settings\Api\Controllers\ShowDocumentController;
use App\Features\Settings\Models\Document;
use Illuminate\Support\Facades\Route;

Route::get('staff/documents/{document}', ShowDocumentController::class)
    ->whereNumber('document')
    ->name(Document::SHOW_ROUTE);
