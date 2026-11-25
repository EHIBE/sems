<?php

declare(strict_types=1);

use App\Features\Telegram\Providers\TelegramFeatureProvider;

it('is listed in the bootstrap providers', function (): void {
    $registered = require base_path('bootstrap/providers.php');

    expect($registered)->toContain(TelegramFeatureProvider::class);
});
