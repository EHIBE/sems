<?php

declare(strict_types=1);

namespace App\Features\Notifications\Enums;

enum NotificationChannel: string
{
    case Database = 'database';
    case Reverb = 'reverb';
    case WebPush = 'web_push';
    case Telegram = 'telegram';
    case Messenger = 'messenger';
    case Email = 'email';

    public function isExternal(): bool
    {
        return match ($this) {
            self::Database, self::Reverb => false,
            self::WebPush, self::Telegram, self::Messenger, self::Email => true,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Database => 'Database',
            self::Reverb => 'Reverb',
            self::WebPush => 'Web push',
            self::Telegram => 'Telegram',
            self::Messenger => 'Messenger',
            self::Email => 'Email',
        };
    }
}
