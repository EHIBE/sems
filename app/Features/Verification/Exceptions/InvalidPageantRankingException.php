<?php

declare(strict_types=1);

namespace App\Features\Verification\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class InvalidPageantRankingException extends ProblemException
{
    public static function weightsDoNotTotal(int $totalHundredths): self
    {
        return new self('The segment weights of the pageant do not total 100.', ['total_hundredths' => $totalHundredths]);
    }

    public static function noEntries(): self
    {
        return new self('The pageant has no entries to rank.');
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
