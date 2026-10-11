<?php

declare(strict_types=1);

namespace App\Features\Directory\Tests\Support;

use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;

final class RecordingAuditRecorder implements AuditRecorder
{
    /**
     * @var array<int, AuditEntryData>
     */
    public array $entries = [];

    public function execute(AuditEntryData $entry): void
    {
        $this->entries[] = $entry;
    }
}
