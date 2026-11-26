<?php

declare(strict_types=1);

use App\Features\Telegram\Api\Controllers\TelegramWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('telegram/webhook', TelegramWebhookController::class)->name('api.telegram.webhook');
