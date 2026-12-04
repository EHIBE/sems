<?php

declare(strict_types=1);

namespace App\Features\Settings\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class HelpTicketAnswered implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $ticketId,
        public int $requesterId,
        public string $panel,
        public string $subject,
    ) {}
}
