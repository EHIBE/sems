<?php

declare(strict_types=1);

namespace App\Features\Verification\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class LockBlockedException extends ProblemException
{
    /**
     * @param  list<string>  $blocking
     */
    public static function scopesNotReady(array $blocking): self
    {
        return new self(
            'The event cannot be locked yet: '.implode('; ', $blocking).'.',
            ['blocking' => $blocking],
        );
    }

    public static function nothingToLock(): self
    {
        return new self('The event is already locked.');
    }

    public function problemType(): ProblemType
    {
        return ProblemType::VersionConflict;
    }
}
