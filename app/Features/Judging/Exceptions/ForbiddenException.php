<?php

declare(strict_types=1);

namespace App\Features\Judging\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class ForbiddenException extends ProblemException
{
    public const string SIGN_IN_WINDOW_CLOSED = 'sign-in-window-closed';

    public static function to(string $action): self
    {
        return new self("You are not allowed to {$action}.");
    }

    public static function signInWindowClosed(): self
    {
        return new self(self::SIGN_IN_WINDOW_CLOSED);
    }

    public function problemType(): ProblemType
    {
        return ProblemType::Forbidden;
    }
}
