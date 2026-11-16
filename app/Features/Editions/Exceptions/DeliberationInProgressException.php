<?php

declare(strict_types=1);

namespace App\Features\Editions\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class DeliberationInProgressException extends ProblemException
{
    public static function for(int $editionId): self
    {
        return new self('The final deliberation is in progress, close the edition after COA finalizes it.', ['edition_id' => $editionId]);
    }

    public function problemType(): ProblemType
    {
        return ProblemType::VersionConflict;
    }
}
