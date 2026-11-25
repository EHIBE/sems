<?php

declare(strict_types=1);

namespace App\Features\Telegram\Exceptions;

use RuntimeException;

final class TelegramRateLimitedException extends RuntimeException
{
    public function __construct(public readonly int $retryAfter)
    {
        parent::__construct("Telegram rate limit reached. Retry after {$retryAfter} s.");
    }
}
