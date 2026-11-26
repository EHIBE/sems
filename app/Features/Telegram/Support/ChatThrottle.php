<?php

declare(strict_types=1);

namespace App\Features\Telegram\Support;

use App\Features\Telegram\Exceptions\TelegramRateLimitedException;
use Illuminate\Cache\RateLimiter;

final readonly class ChatThrottle
{
    public const int MESSAGES_PER_MINUTE = 15;

    public const int COMMANDS_PER_MINUTE = 20;

    public function __construct(private RateLimiter $limiter) {}

    public function holdSend(int $chatId): void
    {
        foreach ([[1, 1], [self::MESSAGES_PER_MINUTE, 60]] as [$maxAttempts, $decaySeconds]) {
            $key = 'telegram-send:'.$chatId.':'.$decaySeconds;

            if ($this->limiter->tooManyAttempts($key, $maxAttempts)) {
                throw new TelegramRateLimitedException(max(1, $this->limiter->availableIn($key)));
            }
        }

        $this->limiter->hit('telegram-send:'.$chatId.':1', 1);
        $this->limiter->hit('telegram-send:'.$chatId.':60', 60);
    }

    public function allowsCommand(int $chatId): bool
    {
        return $this->limiter->attempt('telegram-command:'.$chatId, self::COMMANDS_PER_MINUTE, static fn (): bool => true, 60) !== false;
    }
}
