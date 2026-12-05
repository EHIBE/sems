<?php

declare(strict_types=1);

namespace App\Features\Settings\DTOs;

final readonly class OpenHelpTicketData
{
    public function __construct(
        public string $subject,
        public string $message,
    ) {}
}
