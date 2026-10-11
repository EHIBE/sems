<?php

declare(strict_types=1);

namespace App\Features\Notifications\Exceptions;

use LogicException;

final class MissingNotifiableModelException extends LogicException
{
    public static function configured(): self
    {
        return new self('The user model for database notifications is not configured in auth.providers.users.model.');
    }
}
