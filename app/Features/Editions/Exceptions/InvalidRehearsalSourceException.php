<?php

declare(strict_types=1);

namespace App\Features\Editions\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class InvalidRehearsalSourceException extends ProblemException
{
    public static function for(int $editionId): self
    {
        return new self('A rehearsal can only copy the real edition that is active.', ['edition_id' => $editionId]);
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
