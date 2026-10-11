<?php

declare(strict_types=1);

namespace App\Shared\Settings;

interface SettingsReader
{
    public function integer(SettingKey $key, ?int $editionId = null): int;

    public function boolean(SettingKey $key, ?int $editionId = null): bool;

    public function string(SettingKey $key, ?int $editionId = null): string;
}
