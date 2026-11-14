<?php

declare(strict_types=1);

namespace App\Features\Reporting\Policies;

use App\Features\Reporting\Enums\ReportKind;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;

final readonly class ReportPolicy
{
    public function __construct(private ReportingAccess $access) {}

    public function export(Actor|ActorData $actor, ReportKind $kind): bool
    {
        return $this->access->canExport($this->access->data($actor), $kind);
    }
}
