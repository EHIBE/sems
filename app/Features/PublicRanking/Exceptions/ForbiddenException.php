<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class ForbiddenException extends ProblemException
{
    public static function forRelease(): self
    {
        return new self('You are not allowed to run the public release.');
    }

    public static function forCurtain(): self
    {
        return new self('You are not allowed to hide or reveal the public standings.');
    }

    public static function forSlides(): self
    {
        return new self('You are not allowed to change the TV slideshow.');
    }

    public function problemType(): ProblemType
    {
        return ProblemType::Forbidden;
    }
}
