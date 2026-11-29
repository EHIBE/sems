<?php

declare(strict_types=1);

namespace App\Features\Verification\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class DependentRoundPlayedException extends ProblemException
{
    public static function for(string $sourceName, string $dependentName, int $dependentRoundId): self
    {
        $message = "The winner of {$sourceName} cannot change while {$dependentName} has a result. Reopen {$dependentName} first.";

        return new self($message, ['errors' => ['round' => [$message]], 'round_id' => $dependentRoundId]);
    }

    public function problemType(): ProblemType
    {
        return ProblemType::VersionConflict;
    }
}
