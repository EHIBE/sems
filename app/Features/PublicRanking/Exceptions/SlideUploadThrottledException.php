<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Exceptions;

use App\Features\PublicRanking\DTOs\SlideData;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class SlideUploadThrottledException extends ProblemException
{
    public static function make(): self
    {
        return new self(sprintf('You can upload at most %d slide images a minute. Wait a minute, then save again.', SlideData::UPLOADS_PER_MINUTE));
    }

    public function problemType(): ProblemType
    {
        return ProblemType::RateLimited;
    }
}
