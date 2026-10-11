<?php

declare(strict_types=1);

namespace App\Features\Editions\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class NotARehearsalEditionException extends ProblemException
{
    public static function for(int $editionId): self
    {
        return new self('Only a rehearsal edition can be reset.', ['edition_id' => $editionId]);
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
