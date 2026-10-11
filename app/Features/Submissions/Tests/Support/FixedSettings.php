<?php

declare(strict_types=1);

namespace App\Features\Submissions\Tests\Support;

use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;

final readonly class FixedSettings implements SettingsReader
{
    public function __construct(private int $editWindowMinutes) {}

    public function integer(SettingKey $key, ?int $editionId = null): int
    {
        if ($key === SettingKey::SubmissionsEditWindowMinutes) {
            return $this->editWindowMinutes;
        }

        return (int) $key->defaultValue();
    }

    public function boolean(SettingKey $key, ?int $editionId = null): bool
    {
        return (bool) $key->defaultValue();
    }

    public function string(SettingKey $key, ?int $editionId = null): string
    {
        return (string) $key->defaultValue();
    }
}
