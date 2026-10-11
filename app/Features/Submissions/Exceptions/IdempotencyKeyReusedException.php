<?php

declare(strict_types=1);

namespace App\Features\Submissions\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class IdempotencyKeyReusedException extends ProblemException
{
    public static function withDifferentPayload(): self
    {
        return new self('This idempotency key was already used for a different request.');
    }

    public static function withDifferentContent(): self
    {
        return new self('This client uuid was already used for a different result.');
    }

    public function problemType(): ProblemType
    {
        return ProblemType::IdempotencyKeyReused;
    }
}
