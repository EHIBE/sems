<?php

declare(strict_types=1);

namespace App\Features\Directory\Policies;

use App\Features\Directory\Exceptions\ForbiddenException;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;

final readonly class DirectoryAccess
{
    public const string MANAGE_ABILITY = 'directory.manage';

    public function __construct(private AuditRecorder $audit) {}

    public function canRead(ActorData $actor): bool
    {
        return $actor->hasRole(...Role::cases());
    }

    public function canManage(ActorData $actor): bool
    {
        return $actor->hasRole(Role::SsgOfficer, Role::JpgAdmin);
    }

    public function authorizeManagement(ActorData $actor, AuditSubject $subject, ?int $subjectId): void
    {
        if ($this->canManage($actor)) {
            return;
        }

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::AuthDenied,
            actor: $actor,
            subject: $subject,
            subjectId: $subjectId,
            reason: self::MANAGE_ABILITY,
        ));

        throw new ForbiddenException;
    }
}
