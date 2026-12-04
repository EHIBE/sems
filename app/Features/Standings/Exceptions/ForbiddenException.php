<?php

declare(strict_types=1);

namespace App\Features\Standings\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class ForbiddenException extends ProblemException
{
    public static function forRecompute(): self
    {
        return new self('You are not allowed to recompute the standings.');
    }

    public static function forTieDecision(): self
    {
        return new self('You are not allowed to record a tie decision.');
    }

    public static function forDeliberation(): self
    {
        return new self('You are not allowed to run the final deliberation or change its deductions.');
    }

    public static function forAward(): self
    {
        return new self('You are not allowed to record or remove an addition.');
    }

    public static function forAwardCatalogue(): self
    {
        return new self('You are not allowed to manage awards.');
    }

    public static function forAwardWinner(): self
    {
        return new self('You are not allowed to assign or remove an award winner.');
    }

    public static function forDeductionReport(): self
    {
        return new self('You are not allowed to file, change or withdraw a deduction report.');
    }

    public static function ownReport(): self
    {
        return new self('You cannot review a report you filed yourself.');
    }

    public static function forDeductionReportView(): self
    {
        return new self('You are not allowed to view deduction reports.');
    }

    public function problemType(): ProblemType
    {
        return ProblemType::Forbidden;
    }
}
