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
        $message = match ($key->type()) {
            SettingType::Integer => sprintf('%s must be a whole number from 0 to %d.', $key->label(), UpdateSettingData::MAX_INTEGER),
            SettingType::Boolean => sprintf('%s must be on or off.', $key->label()),
            SettingType::String => sprintf('%s must be valid text of at most %d characters.', $key->label(), UpdateSettingData::MAX_STRING_LENGTH),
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
