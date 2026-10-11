<?php

declare(strict_types=1);

namespace App\Features\Verification\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class ForbiddenException extends ProblemException
{
    public static function notAllowed(): self
    {
        return new self('You are not allowed to verify results.');
    }

    public function problemType(): ProblemType
    {
        return ProblemType::Forbidden;
    }
}
