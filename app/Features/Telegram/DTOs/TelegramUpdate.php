<?php

declare(strict_types=1);

namespace App\Features\Telegram\DTOs;

use App\Features\Telegram\Enums\ChatKind;

final readonly class TelegramUpdate
{
    public const int MAX_TEXT_LENGTH = 200;

    public function __construct(
        public int $updateId,
        public int $chatId,
        public ChatKind $chatKind,
        public string $text,
        public ?string $callbackQueryId = null,
        public ?string $username = null,
    ) {}

    /**
     * @param  array<mixed>  $payload
     */
    public static function fromPayload(array $payload): ?self
    {
        $updateId = $payload['update_id'] ?? null;

        if (! is_int($updateId)) {
            return null;
        }

        if (is_array($payload['message'] ?? null)) {
            return self::fromMessage($updateId, $payload['message'], null, 'text');
        }

        $callback = $payload['callback_query'] ?? null;

        if (! is_array($callback) || ! is_string($callback['id'] ?? null) || ! is_array($callback['message'] ?? null)) {
            return null;
        }

        return self::fromMessage($updateId, ['data' => $callback['data'] ?? null, 'chat' => $callback['message']['chat'] ?? null, 'from' => $callback['from'] ?? null], $callback['id'], 'data');
    }

    public function isCallback(): bool
    {
        return $this->callbackQueryId !== null;
    }

    /**
     * @param  array<mixed>  $message
     */
    private static function fromMessage(int $updateId, array $message, ?string $callbackQueryId, string $textField): ?self
    {
        $chat = $message['chat'] ?? null;
        $text = $message[$textField] ?? null;

        if (! is_array($chat) || ! is_int($chat['id'] ?? null) || ! is_string($chat['type'] ?? null) || ! is_string($text)) {
            return null;
        }

        $kind = ChatKind::tryFrom($chat['type']);

        if (! $kind instanceof ChatKind || $text === '' || mb_strlen($text) > self::MAX_TEXT_LENGTH) {
            return null;
        }

        $from = $message['from'] ?? null;
        $username = is_array($from) && is_string($from['username'] ?? null) ? $from['username'] : null;

        return new self($updateId, $chat['id'], $kind, $text, $callbackQueryId, $username);
    }
}
