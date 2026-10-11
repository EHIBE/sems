<?php

declare(strict_types=1);

namespace App\Features\Events\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class EventValidationException extends ProblemException
{
    public static function field(string $field, string $message): self
    {
        return new self($message, ['errors' => [$field => [$message]]]);
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
