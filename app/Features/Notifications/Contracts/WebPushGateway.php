<?php

declare(strict_types=1);

namespace App\Features\Notifications\Contracts;

use App\Features\Notifications\DTOs\PushReport;
use App\Features\Notifications\DTOs\PushTarget;

interface WebPushGateway
{
    public function isConfigured(): bool;

    public function send(PushTarget $target, string $payload): PushReport;
}
