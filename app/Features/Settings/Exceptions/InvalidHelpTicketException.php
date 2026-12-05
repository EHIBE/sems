<?php

declare(strict_types=1);

namespace App\Features\Settings\Exceptions;

use App\Features\Settings\Models\HelpTicket;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class InvalidHelpTicketException extends ProblemException
{
    public function __construct(string $message, private readonly ProblemType $type = ProblemType::ValidationFailed)
    {
        parent::__construct($message);
    }

    public static function subject(): self
    {
        return new self(sprintf('Write a subject of at most %d characters.', HelpTicket::SUBJECT_MAX_LENGTH));
    }

    public static function message(): self
    {
        return new self(sprintf('Write a message of at most %d characters.', HelpTicket::MESSAGE_MAX_LENGTH));
    }

    public static function closed(): self
    {
        return new self('That help ticket is closed.');
    }

    public static function notFound(): self
    {
        return new self('That help ticket was not found.', ProblemType::NotFound);
    }

    public function problemType(): ProblemType
    {
        return $this->type;
    }
}
