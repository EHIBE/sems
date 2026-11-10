<?php

declare(strict_types=1);

namespace App\Features\Accounts\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class ForbiddenAccountOperationException extends ProblemException
{
    public static function deactivatingOwnAccount(): self
    {
        return new self('You cannot deactivate your own account.');
    }

    public static function changingOwnRole(): self
    {
        return new self('You cannot change your own role.');
    }

    public static function removingLastSuperAdmin(): self
    {
        return new self('The last active super administrator cannot be deactivated or given another role.');
    }

    public function problemType(): ProblemType
    {
        return ProblemType::Forbidden;
    }
}
