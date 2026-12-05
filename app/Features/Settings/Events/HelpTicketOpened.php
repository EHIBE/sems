<?php

declare(strict_types=1);

namespace App\Features\Settings\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class HelpTicketOpened implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $ticketId,
        public string $requesterName,
        public string $panel,
        public string $subject,
    ) {}
}
