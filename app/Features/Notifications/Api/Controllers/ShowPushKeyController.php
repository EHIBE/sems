<?php

declare(strict_types=1);

namespace App\Features\Notifications\Api\Controllers;

use App\Features\Notifications\Api\Resources\PushKeyResource;
use App\Features\Notifications\Support\WebPushConfig;

final class ShowPushKeyController
{
    public function __invoke(WebPushConfig $config): PushKeyResource
    {
        return new PushKeyResource($config->isConfigured() ? $config->publicKey() : null);
    }
}
