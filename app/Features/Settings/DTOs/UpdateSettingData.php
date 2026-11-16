<?php

declare(strict_types=1);

namespace App\Features\Settings\DTOs;

use App\Shared\Settings\SettingKey;

final readonly class UpdateSettingData
{
    public const int MAX_INTEGER = 10080;

    public const int MAX_STRING_LENGTH = 5000;

    public const string COLOUR_PATTERN = '/\A#[0-9A-Fa-f]{6}\z/';

    public const string IMAGE_PATH_PATTERN = '/\Abranding\/[A-Za-z0-9]{40}\.(png|jpg|webp)\z/';

    public function __construct(
        public SettingKey $key,
        public int|bool|string $value,
        public ?int $editionId = null,
    ) {}
}
