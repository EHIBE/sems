<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Exceptions;

use App\Features\PublicRanking\DTOs\CurtainData;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class InvalidCurtainException extends ProblemException
{
    public static function mode(): self
    {
        return new self('Choose Curtain or Anonymous.', ['field' => 'mode']);
    }

    public static function headline(): self
    {
        return new self(sprintf('The headline must be one line of %d to %d characters.', CurtainData::HEADLINE_MIN_LENGTH, CurtainData::HEADLINE_MAX_LENGTH), ['field' => 'headline']);
    }

    public static function message(): self
    {
        return new self(sprintf('The message must be plain text of at most %d characters.', CurtainData::MESSAGE_MAX_LENGTH), ['field' => 'message']);
    }

    public static function revealTime(): self
    {
        return new self('The reveal time must be in the future.', ['field' => 'reveal_at']);
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
