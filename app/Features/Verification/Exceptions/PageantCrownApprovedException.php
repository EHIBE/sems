<?php

declare(strict_types=1);

namespace App\Features\Verification\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class PageantCrownApprovedException extends ProblemException
{
    public static function for(string $segmentName, string $pageantName): self
    {
        $message = "The score of {$segmentName} cannot change after the final ranking of {$pageantName} is approved. Reopen the final ranking first.";

        return new self($message, ['errors' => ['result' => [$message]]]);
    }

    public static function forTiebreaker(string $pageantName): self
    {
        $message = "The final ranking of {$pageantName} is approved, so its tie cannot be broken now. Reopen the final ranking first.";

        return new self($message, ['errors' => ['result' => [$message]]]);
    }

    public function problemType(): ProblemType
    {
        return ProblemType::VersionConflict;
    }
}
