<?php

declare(strict_types=1);

namespace App\Features\Telegram\Support;

use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;

final readonly class StaffGroups
{
    private const array ROLES = ['tabulator', 'organizer', 'publication', 'admin'];

    public function __construct(private SettingsReader $settings) {}

    /**
     * @return list<string> The staff roles whose alerts go to this chat
     */
    public function rolesOf(int $chatId): array
    {
        return array_values(array_filter(self::ROLES, function (string $role) use ($chatId): bool {
            $key = SettingKey::telegramChat($role);

            return $key instanceof SettingKey && $this->settings->string($key) === (string) $chatId;
        }));
    }
}
