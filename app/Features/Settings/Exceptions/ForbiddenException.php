<?php

declare(strict_types=1);

namespace App\Features\Settings\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class ForbiddenException extends ProblemException
{
    public static function forSettingUpdate(): self
    {
        return new self('You are not allowed to change this setting.');
    }

    public function problemType(): ProblemType
    {
        return ProblemType::Forbidden;
    }
}
