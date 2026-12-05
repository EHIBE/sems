<?php

declare(strict_types=1);

namespace App\Features\Notifications\DTOs;

final readonly class UnsubscribePushData
{
    public function __construct(public string $endpoint) {}
}
