<?php

declare(strict_types=1);

namespace App\Features\Telegram\Tests\Support;

use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;

final readonly class TelegramSettings implements SettingsReader
{
    public const string TABULATOR_CHAT = '-1001000000001';

    public const string ORGANIZER_CHAT = '-1001000000002';

    public const string PUBLICATION_CHAT = '-1001000000003';

    public const string ADMIN_CHAT = '-1001000000004';

    public const array ALL_CHATS = [
        'tabulator' => self::TABULATOR_CHAT,
        'organizer' => self::ORGANIZER_CHAT,
        'publication' => self::PUBLICATION_CHAT,
        'admin' => self::ADMIN_CHAT,
    ];

    /**
     * @param  array<string, string>  $chats
     */
    public function __construct(
        private bool $enabled = true,
        private array $chats = self::ALL_CHATS,
    ) {}

    /**
     * @param  array<string, string>  $chats
     */
    public static function use(bool $enabled = true, array $chats = self::ALL_CHATS): void
    {
        app()->instance(SettingsReader::class, new self($enabled, $chats));
    }

    public function integer(SettingKey $key, ?int $editionId = null): int
    {
        return (int) $key->defaultValue();
    }

    public function boolean(SettingKey $key, ?int $editionId = null): bool
    {
        return $key === SettingKey::FlagTelegramNotifications ? $this->enabled : (bool) $key->defaultValue();
    }

    public function string(SettingKey $key, ?int $editionId = null): string
    {
        if (! $key->isTelegramChat()) {
            return (string) $key->defaultValue();
        }

        return $this->chats[substr($key->value, strlen('telegram.chat.'))] ?? '';
    }
}
