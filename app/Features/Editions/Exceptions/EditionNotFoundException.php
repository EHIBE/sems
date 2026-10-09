<?php

declare(strict_types=1);

namespace App\Features\Editions\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class EditionNotFoundException extends ProblemException
{
    public static function for(int $editionId): self
    {
        return new self('This edition does not exist.', ['edition_id' => $editionId]);
    }

    public function problemType(): ProblemType
    {
        return ProblemType::NotFound;
    }
}
