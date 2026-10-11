<?php

declare(strict_types=1);

namespace App\Features\Judging\Tests\Support;

use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use RuntimeException;

final class FailingAuditRecorder implements AuditRecorder
{
    public function execute(AuditEntryData $entry): void
    {
        throw new RuntimeException('The audit row could not be written.');
    }
}
