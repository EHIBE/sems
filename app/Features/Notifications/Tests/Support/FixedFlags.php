<?php

declare(strict_types=1);

namespace App\Features\Notifications\Tests\Support;

use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;

final readonly class FixedFlags implements SettingsReader
{
    public function __construct(
        private bool $reverb = true,
        private bool $database = true,
    ) {}

    public function integer(SettingKey $key, ?int $editionId = null): int
    {
        return (int) $key->defaultValue();
    }

    public function boolean(SettingKey $key, ?int $editionId = null): bool
    {
        return match ($key) {
            SettingKey::FlagReverbNotifications => $this->reverb,
            SettingKey::FlagDatabaseNotifications => $this->database,
            default => (bool) $key->defaultValue(),
        };
    }

    public function string(SettingKey $key, ?int $editionId = null): string
    {
        return (string) $key->defaultValue();
    }
}
