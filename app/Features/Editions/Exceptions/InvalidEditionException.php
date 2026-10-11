<?php

declare(strict_types=1);

namespace App\Features\Editions\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class InvalidEditionException extends ProblemException
{
    public static function blankName(): self
    {
        return new self('The edition name is required.', ['field' => 'name']);
    }

    public static function nameTooLong(int $limit): self
    {
        return new self("The edition name may not be longer than {$limit} characters.", ['field' => 'name']);
    }

    public static function yearOutOfRange(): self
    {
        return new self('The edition year must be a four-digit year.', ['field' => 'year']);
    }

    public static function endsBeforeStart(): self
    {
        return new self('The edition cannot end before it starts.', ['field' => 'ends_on']);
    }

    public static function releaseDelayOutOfRange(int $maximum): self
    {
        return new self("The release delay must be between 0 and {$maximum} minutes.", ['field' => 'release_delay_minutes']);
    }

    public static function kindIsFixed(): self
    {
        return new self('An edition cannot change between real and rehearsal after it is created.', ['field' => 'kind']);
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
