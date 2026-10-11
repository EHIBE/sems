<?php

declare(strict_types=1);

namespace App\Shared\Media;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class UnsupportedPhotoException extends ProblemException
{
    public static function notAPhoto(): self
    {
        return new self('The file is not a JPEG or WebP photo.');
    }

    public function problemType(): ProblemType
    {
        return ProblemType::UnsupportedMediaType;
    }
}
