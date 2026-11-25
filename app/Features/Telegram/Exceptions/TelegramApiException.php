<?php

declare(strict_types=1);

namespace App\Features\Telegram\Exceptions;

use RuntimeException;

final class TelegramApiException extends RuntimeException
{
    public function __construct(string $message, public readonly int $status = 0)
    {
        parent::__construct($message);
    }

    public static function notConfigured(): self
    {
        return new self('The Telegram bot token is not set.');
    }

    public static function unreachable(string $method): self
    {
        return new self("Telegram could not be reached for {$method}.");
    }

    public static function refused(string $method, int $status, string $description): self
    {
        return new self("Telegram refused {$method} with {$status}: ".mb_substr($description, 0, 200), $status);
    }

    public static function chatMoved(int $newChatId): self
    {
        return new self("The group became a supergroup with chat id {$newChatId}. Put the new id in System settings, Telegram groups.", 400);
    }

    public function isPermanent(): bool
    {
        return $this->status >= 400 && $this->status < 500;
    }
}
