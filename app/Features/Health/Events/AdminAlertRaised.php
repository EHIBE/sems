<?php

declare(strict_types=1);

namespace App\Features\Health\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class AdminAlertRaised implements ShouldDispatchAfterCommit
{
    public function __construct(
        public string $kind,
        public string $severity,
        public string $message,
    ) {}
}
