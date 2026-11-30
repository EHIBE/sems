<?php

declare(strict_types=1);

namespace App\Features\Events\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class InvalidSegmentException extends ProblemException
{
    public static function field(string $field, string $message): self
    {
        return new self($message, ['errors' => [$field => [$message]]]);
    }

    public static function weightsDoNotTotal(string $total): self
    {
        return self::field('segments', "Segment weights total {$total}. They must total 100.");
    }

    public static function notAPageant(): self
    {
        return self::field('event_id', 'Only a pageant has segments. Turn on Pageant for this event first.');
    }

    public static function entriesFollowPageant(): self
    {
        return self::field('entries', 'The entries of a segment follow its pageant. Change them on the pageant.');
    }

    public static function pageantTakesNoResult(): self
    {
        return self::field('event_id', 'A pageant takes no typed result. Its final ranking is built from the approved segment results.');
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
