<?php

declare(strict_types=1);

namespace App\Features\Accounts\Support;

use App\Features\Accounts\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ImpersonationContext;
use Illuminate\Auth\Events\CurrentDeviceLogout;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\ConnectionInterface;
use STS\FilamentImpersonate\Events\LeaveImpersonation;

final readonly class ImpersonationSession
{
    public const string SESSION_ENDED_REASON = 'The session ended while viewing as this account.';

    public function __construct(
        private Session $session,
        private ConnectionInterface $db,
        private AuditRecorder $audit,
        private ImpersonationContext $impersonation,
    ) {}

    public function entered(): void
    {
        $this->rotateSession();
    }

    public function left(LeaveImpersonation $event): void
    {
        $this->rotateSession();

        if (! $event->impersonator instanceof User) {
            return;
        }

        $this->recordEnd($event->impersonator->toActorData(), $event->impersonated?->getAuthIdentifier());
    }

    public function signedOut(CurrentDeviceLogout $event): void
    {
        $impersonatorId = $this->impersonation->impersonatorId();

        if ($impersonatorId === null || ! $event->user instanceof User) {
            return;
        }

        $this->recordEnd($event->user->toActorData()->impersonatedBy($impersonatorId), $event->user->id, self::SESSION_ENDED_REASON);
    }

    private function rotateSession(): void
    {
        $this->session->migrate(true);
        $this->session->regenerateToken();
    }

    private function recordEnd(ActorData $actor, mixed $targetId, ?string $reason = null): void
    {
        $this->db->transaction(fn () => $this->audit->execute(new AuditEntryData(
            action: AuditAction::AccountImpersonationEnded,
            actor: $actor,
            subject: AuditSubject::User,
            subjectId: is_int($targetId) ? $targetId : null,
            reason: $reason,
        )));
    }
}
