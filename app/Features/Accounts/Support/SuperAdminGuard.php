<?php

declare(strict_types=1);

namespace App\Features\Accounts\Support;

use App\Features\Accounts\Exceptions\ForbiddenAccountOperationException;
use App\Features\Accounts\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use Closure;

final readonly class SuperAdminGuard
{
    public function __construct(private AuditRecorder $audit) {}

    public function assertAnotherActive(User $user): void
    {
        if ($user->role !== Role::SuperAdmin || ! $user->active) {
            return;
        }

        $others = User::query()
            ->where('role', Role::SuperAdmin->value)
            ->where('active', true)
            ->whereKeyNot($user->id)
            ->lockForUpdate()
            ->count();

        if ($others === 0) {
            throw ForbiddenAccountOperationException::removingLastSuperAdmin();
        }
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $change
     * @return TResult
     */
    public function auditRefusal(ActorData $actor, User $user, Closure $change): mixed
    {
        try {
            return $change();
        } catch (ForbiddenAccountOperationException $forbiddenAccountOperationException) {
            $this->refuse($actor, $user, $forbiddenAccountOperationException);
        }
    }

    public function refuse(ActorData $actor, User $user, ForbiddenAccountOperationException $refusal): never
    {
        $this->audit->execute(new AuditEntryData(
            action: AuditAction::AuthDenied,
            actor: $actor,
            subject: AuditSubject::User,
            subjectId: $user->id,
            reason: 'Refused: '.$refusal->problemDetail(),
        ));

        throw $refusal;
    }
}
