<?php

declare(strict_types=1);

namespace App\Features\Judging\Exceptions;

use Illuminate\Http\Exceptions\ThrottleRequestsException;

final class JudgeLockedOutException extends ThrottleRequestsException
{
    public static function retryAfter(int $seconds): self
    {
        return new self('Too many attempts. Try again later.', null, ['Retry-After' => (string) max(1, $seconds)]);
    }
}
