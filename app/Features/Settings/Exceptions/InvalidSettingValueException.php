<?php

declare(strict_types=1);

namespace App\Features\Settings\Exceptions;

use App\Features\Settings\DTOs\UpdateSettingData;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingType;

final class InvalidSettingValueException extends ProblemException
{
    public static function forKey(SettingKey $key): self
    {
        $message = $key->isTelegramChat() ? sprintf('%s must be a Telegram chat id such as -1001234567890, or empty.', $key->label()) : match ($key->type()) {
            SettingType::Integer => sprintf('%s must be a whole number from 0 to %d.', $key->label(), UpdateSettingData::MAX_INTEGER),
            SettingType::Boolean => sprintf('%s must be on or off.', $key->label()),
            SettingType::String => sprintf('%s must be valid text of at most %d characters.', $key->label(), $key->maxLength()),
            SettingType::Colour => sprintf('%s must be a six-digit hex colour such as #1E7A49.', $key->label()),
            SettingType::Image => sprintf('%s must be a PNG, JPEG or WebP image uploaded here.', $key->label()),
        };

        return new self($message, ['errors' => [$key->value => [$message]]]);
    }

    public static function forEdition(): self
    {
        $message = 'The edition must be a positive number.';

        return new self($message, ['errors' => ['edition_id' => [$message]]]);
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
