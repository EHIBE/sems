<?php

declare(strict_types=1);

namespace App\Features\Telegram\Support;

use App\Features\Notifications\DTOs\NotificationMessage;
use App\Features\Notifications\Support\DisplayTime;
use App\Features\Telegram\DTOs\TelegramReply;
use Carbon\CarbonImmutable;

final readonly class MessageFormatter
{
    public function __construct(private DisplayTime $time) {}

    public function alert(NotificationMessage $message): TelegramReply
    {
        $subject = $message->eventName ?? $message->editionName ?? 'SEMS';
        $category = $message->eventName !== null && $message->category !== null ? ' ('.$message->category.')' : '';
        $context = array_filter([$message->editionName, $this->time->clockTime($message->occurredAt, $this->time->now())], static fn (?string $part): bool => $part !== null && $part !== '');

        return TelegramText::reply(
            [
                '<b>['.TelegramText::escape(mb_strtoupper($message->status)).']</b> '.TelegramText::escape($subject.$category),
                TelegramText::escape($message->summary),
                TelegramText::escape(implode(', ', $context)),
            ],
            [[['text' => 'Open', 'url' => $message->url]]],
        );
    }

    public function moment(CarbonImmutable $moment): string
    {
        return $this->time->format($moment, 'D j M, H:i');
    }

    public function clock(CarbonImmutable $moment): string
    {
        return $this->time->format($moment, 'H:i');
    }

    public function updated(CarbonImmutable $moment): string
    {
        return '<i>Last updated '.TelegramText::escape($this->moment($moment)).', Manila time.</i>';
    }

    public function today(): CarbonImmutable
    {
        return $this->time->now()->startOfDay();
    }

    public function now(): CarbonImmutable
    {
        return $this->time->now();
    }

    public function localDay(CarbonImmutable $moment): string
    {
        return $this->time->format($moment, 'Y-m-d');
    }

    public function timezone(): string
    {
        return $this->time->timezone();
    }
}
