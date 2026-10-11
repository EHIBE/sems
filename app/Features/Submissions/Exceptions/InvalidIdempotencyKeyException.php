<?php

declare(strict_types=1);

namespace App\Features\Submissions\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class InvalidIdempotencyKeyException extends ProblemException
{
    public const string HEADER = 'Idempotency-Key';

    public static function missing(): self
    {
        return new self('The request needs an idempotency key.', ['errors' => [self::HEADER => ['The Idempotency-Key header is required.']]]);
    }

    public static function malformed(): self
    {
        return new self('The idempotency key is not valid.', ['errors' => [self::HEADER => ['The Idempotency-Key header must be a UUID version 4.']]]);
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
