<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Exceptions;

use App\Features\PublicRanking\DTOs\SlideData;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class InvalidSlideException extends ProblemException
{
    public static function duration(): self
    {
        return new self(sprintf('The duration must be a whole number of seconds from %d to %d.', SlideData::MIN_SECONDS, SlideData::MAX_SECONDS), ['field' => 'duration_seconds']);
    }

    public static function altText(): self
    {
        return new self(sprintf('Describe the image in one line of at most %d characters.', SlideData::ALT_MAX_LENGTH), ['field' => 'image_alt']);
    }

    public static function imageRequired(): self
    {
        return new self('Upload the slide image.', ['field' => 'image']);
    }

    public static function tooMany(): self
    {
        return new self(sprintf('The slideshow already has %d custom slides. Delete one first.', SlideData::MAX_CUSTOM_SLIDES));
    }

    public static function builtInContent(): self
    {
        return new self('A built-in slide only takes a duration. Its content comes from SEMS.');
    }

    public static function builtInDelete(): self
    {
        return new self('A built-in slide cannot be deleted. Turn it off instead.');
    }

    public static function standingsAlwaysOn(): self
    {
        return new self('The standings slide always stays on.');
    }

    public static function order(): self
    {
        return new self('The slide order is out of date. Reload the page and try again.');
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
