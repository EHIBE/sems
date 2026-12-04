<?php

declare(strict_types=1);

namespace App\Features\Judging\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class TabulationBlockedException extends ProblemException
{
    public const string METHOD_UNSET = 'method_unset';

    public const string METHOD_NOT_IMPLEMENTED = 'method_not_implemented';

    public const string SETUP_INCOMPLETE = 'setup_incomplete';

    public const string RESULT_REFUSED = 'result_refused';

    public const string ROUNDS_PENDING = 'rounds_pending';

    public function __construct(string $detail, public readonly string $reason)
    {
        parent::__construct($detail, ['reason' => $reason]);
    }

    public static function methodUnset(): self
    {
        return new self('The judging method of this event is not set, so the round cannot be tabulated.', self::METHOD_UNSET);
    }

    public static function methodNotImplemented(string $method): self
    {
        return new self("The {$method} method is not available yet, so the round cannot be tabulated.", self::METHOD_NOT_IMPLEMENTED);
    }

    public static function setupIncomplete(): self
    {
        return new self('The scale or the criteria of this event are not set, so the round cannot be tabulated.', self::SETUP_INCOMPLETE);
    }

    public static function roundsPending(): self
    {
        return new self('This event combines its rounds, and an earlier judged round is not tabulated yet. Tabulate the earlier rounds first.', self::ROUNDS_PENDING);
    }

    public static function resultRefused(string $detail): self
    {
        return new self($detail, self::RESULT_REFUSED);
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
