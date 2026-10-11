<?php

declare(strict_types=1);

namespace App\Features\Verification\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class PhotosPendingException extends ProblemException
{
    public static function awaiting(int $received, int $expected): self
    {
        return new self(
            'The result cannot be approved yet.',
            ['errors' => ['photos' => ["Wait for the score-sheet photos ({$received} of {$expected} received) or waive them with a reason."]]],
        );
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
