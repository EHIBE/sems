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
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\ConnectionInterface;
use STS\FilamentImpersonate\Events\EnterImpersonation;
use STS\FilamentImpersonate\Events\LeaveImpersonation;

final readonly class ImpersonationSession
{
    public const string SESSION_ENDED_REASON = 'The session ended while viewing as this account.';

    public const string PASSWORD_CHANGED_REASON = 'The super administrator password changed while viewing as another account, so the session was signed out.';

    private const string IMPERSONATOR_PASSWORD_KEY = 'sems.impersonator_password';

    public function __construct(
        private Session $session,
        private AuthFactory $auth,
        private ConnectionInterface $db,
        private AuditRecorder $audit,
        private ImpersonationContext $impersonation,
    ) {}

    public function entered(EnterImpersonation $event): void
    {
        $this->rotateSession();
        $this->session->put(self::IMPERSONATOR_PASSWORD_KEY, $this->fingerprint($event->impersonator));
    }

    public function left(LeaveImpersonation $event): void
    {
        $this->rotateSession();
        $fingerprint = $this->session->pull(self::IMPERSONATOR_PASSWORD_KEY);

        if (! $event->impersonator instanceof User) {
            return;
        }

        $isPasswordUnchanged = is_string($fingerprint) && hash_equals($fingerprint, $this->fingerprint($event->impersonator));

        $this->recordEnd($event->impersonator->toActorData(), $event->impersonated?->getAuthIdentifier(), $isPasswordUnchanged ? null : self::PASSWORD_CHANGED_REASON);

        if (! $isPasswordUnchanged) {
            $this->signOut();
        }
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

    private function signOut(): void
    {
        $guard = $this->auth->guard();

        if ($guard instanceof StatefulGuard) {
            $guard->logout();
        }

        $this->session->invalidate();
    }

    private function fingerprint(Authenticatable $user): string
    {
        return hash('sha256', $user->getAuthPassword());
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
