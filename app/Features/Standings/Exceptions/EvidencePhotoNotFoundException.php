<?php

declare(strict_types=1);

namespace App\Features\Standings\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class EvidencePhotoNotFoundException extends ProblemException
{
    public static function for(int $photoId): self
    {
        return new self('That evidence photo was not found.', ['photo_id' => $photoId]);
    }

    public function problemType(): ProblemType
    {
        return ProblemType::NotFound;
    }
}
