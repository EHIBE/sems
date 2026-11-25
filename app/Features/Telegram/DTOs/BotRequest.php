<?php

declare(strict_types=1);

namespace App\Features\Telegram\DTOs;

use App\Features\Telegram\Enums\ChatKind;

final readonly class BotRequest
{
    public const int MAX_ARGUMENT_LENGTH = 64;

    private const string COMMAND_PATTERN = '/\A\/([a-z0-9_]{1,32})(?:@([A-Za-z0-9_]{5,32}))?(?:\s+(.*))?\z/su';

    private const string CALLBACK_PATTERN = '/\Av1:([a-z0-9_]{1,32})(?::([A-Za-z0-9._-]{1,40}))?\z/';

    public function __construct(
        public int $chatId,
        public ChatKind $chatKind,
        public string $command,
        public string $argument = '',
        public ?string $username = null,
    ) {}

    public static function fromUpdate(TelegramUpdate $update, string $botUsername): ?self
    {
        $pattern = $update->isCallback() ? self::CALLBACK_PATTERN : self::COMMAND_PATTERN;

        if (preg_match($pattern, $update->text, $match) !== 1) {
            return null;
        }

        $mention = $update->isCallback() ? '' : ($match[2] ?? '');

        if ($mention !== '' && strcasecmp($mention, $botUsername) !== 0) {
            return null;
        }

        $argument = trim(preg_replace('/\s+/u', ' ', $match[$update->isCallback() ? 2 : 3] ?? '') ?? '');

        return new self($update->chatId, $update->chatKind, $match[1], mb_substr($argument, 0, self::MAX_ARGUMENT_LENGTH), $update->username);
    }

    public function isGroup(): bool
    {
        return $this->chatKind !== ChatKind::Private;
    }
}
