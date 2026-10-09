<?php

declare(strict_types=1);

namespace App\Shared\Media;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class PhotoTooLargeException extends ProblemException
{
    public static function exceeding(int $limitBytes): self
    {
        return new self('The photo is larger than '.number_format($limitBytes / 1048576, 1).' MB.', ['limit_bytes' => $limitBytes]);
    }

    public function problemType(): ProblemType
    {
        return ProblemType::PayloadTooLarge;
    }
}
