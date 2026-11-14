<?php

declare(strict_types=1);

namespace App\Features\Reporting\Support;

use App\Features\Reporting\DTOs\ReportTable;
use App\Features\Reporting\Enums\ReportKind;
use App\Features\Reporting\Exceptions\ForbiddenException;
use App\Features\Reporting\Policies\ReportingAccess;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use Illuminate\Contracts\Auth\Access\Gate;

final readonly class ReportAuthorizer
{
    public function __construct(private Gate $gate, private AuditRecorder $audit) {}

    public function authorizeExport(ActorData $actor, ReportKind $kind, ?int $editionId): void
    {
        if ($this->gate->forUser($actor)->allows('export', [ReportTable::class, $kind])) {
            return;
        }

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::AuthDenied,
            actor: $actor,
            editionId: $editionId,
            reason: ReportingAccess::EXPORT_ABILITY.'.'.$kind->value,
        ));

        throw ForbiddenException::forExport($kind);
    }
}
