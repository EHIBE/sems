<?php

declare(strict_types=1);

namespace App\Features\Reporting\Exceptions;

use App\Features\Reporting\Enums\ReportKind;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class ForbiddenException extends ProblemException
{
    public static function forExport(ReportKind $kind): self
    {
        return new self('You are not allowed to export the '.mb_strtolower($kind->title()).'.');
    }

    public static function forOtherEdition(): self
    {
        return new self('This record belongs to another edition. Switch to that edition to export it.');
    }

    public function problemType(): ProblemType
    {
        return ProblemType::Forbidden;
    }
}
