<?php

declare(strict_types=1);

namespace App\Features\Verification\Tests\Support;

use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use RuntimeException;

final readonly class FailingAuditRecorder implements AuditRecorder
{
    public function __construct(
        private AuditRecorder $inner,
        private AuditAction $failOn,
    ) {}

    public function execute(AuditEntryData $entry): void
    {
        if ($entry->action === $this->failOn) {
            throw new RuntimeException('The audit log is unavailable.');
        }

        $this->inner->execute($entry);
    }
}
