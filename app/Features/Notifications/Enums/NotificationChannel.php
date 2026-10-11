<?php

declare(strict_types=1);

namespace App\Features\Notifications\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum NotificationChannel: string implements HasColor, HasIcon, HasLabel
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

    public function getLabel(): string
    {
        return $this->label();
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Database => 'gray',
            self::Reverb => 'primary',
            self::WebPush, self::Telegram, self::Messenger, self::Email => 'info',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Database => Heroicon::OutlinedCircleStack,
            self::Reverb => Heroicon::OutlinedSignal,
            self::WebPush => Heroicon::OutlinedBell,
            self::Telegram => Heroicon::OutlinedPaperAirplane,
            self::Messenger => Heroicon::OutlinedChatBubbleLeftRight,
            self::Email => Heroicon::OutlinedEnvelope,
        };
    }
}
