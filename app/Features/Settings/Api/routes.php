<?php

declare(strict_types=1);

use App\Features\Settings\Api\Controllers\ShowBrandingController;
use App\Features\Settings\Api\Controllers\ShowMaintenanceBannerController;
use App\Features\Settings\Api\Controllers\ShowPrivacyNoticeController;
use Illuminate\Support\Facades\Route;

Route::get('privacy-notice', ShowPrivacyNoticeController::class)->name('privacy-notice.show');
Route::get('branding', ShowBrandingController::class)->name('branding.show');
Route::get('maintenance-banner', ShowMaintenanceBannerController::class)->name('maintenance-banner.show');
