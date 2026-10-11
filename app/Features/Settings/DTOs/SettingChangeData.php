<?php

declare(strict_types=1);

namespace App\Features\Settings\DTOs;

use App\Shared\Settings\SettingKey;

final readonly class SettingChangeData
{
    public function __construct(
        public SettingKey $key,
        public int|bool|string $value,
        public ?int $editionId,
        public bool $changed,
    ) {}
}
