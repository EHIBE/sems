<?php

declare(strict_types=1);

namespace App\Features\Reporting\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class ExportRateLimitedException extends ProblemException
{
    public static function retryAfter(int $seconds): self
    {
        return new self('Too many exports. Try again in '.$seconds.' seconds.', ['retry_after' => $seconds]);
    }

    public function problemType(): ProblemType
    {
        return ProblemType::RateLimited;
    }
}
