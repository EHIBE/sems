<?php

declare(strict_types=1);

namespace App\Features\Editions\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;
use Illuminate\Database\UniqueConstraintViolationException;

final class ActiveEditionExistsException extends ProblemException
{
    public static function alreadyActive(int $activeEditionId, string $activeEditionName): self
    {
        return new self(
            "The real edition \"{$activeEditionName}\" is already active. Close it before activating another real edition.",
            ['active_edition_id' => $activeEditionId],
        );
    }

    public static function raceLost(UniqueConstraintViolationException $previous): self
    {
        return new self(
            'Another real edition became active first. Close it before activating this one.',
            [],
            $previous,
        );
    }

    public function problemType(): ProblemType
    {
        return ProblemType::VersionConflict;
    }
}
