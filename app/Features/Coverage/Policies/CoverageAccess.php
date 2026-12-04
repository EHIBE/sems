<?php

declare(strict_types=1);

namespace App\Features\Coverage\Policies;

use App\Features\Coverage\Exceptions\ForbiddenException;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;

final readonly class CoverageAccess
{
    public const string STAFF_ABILITY = 'publication.staff.manage';

    public const string COVERAGE_ABILITY = 'publication.coverage.manage';

    public function __construct(private AuditRecorder $audit) {}

    public function canRead(ActorData $actor): bool
    {
        return $actor->hasRole(Role::Admin, Role::Publication);
    }

    public function canManage(ActorData $actor): bool
    {
        return $actor->hasRole(Role::Publication);
    }

    public function authorizeManagement(ActorData $actor, string $ability, AuditSubject $subject, ?int $subjectId): void
    {
        if ($this->canManage($actor)) {
            return;
        }

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::AuthDenied,
            actor: $actor,
            subject: $subject,
            subjectId: $subjectId,
            reason: $ability,
        ));

        throw new ForbiddenException;
    }
}
