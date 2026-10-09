<?php

declare(strict_types=1);

namespace App\Shared\Audit;

interface AuditRecorder
{
    public function execute(AuditEntryData $entry): void;
}
