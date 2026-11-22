<?php

declare(strict_types=1);

namespace App\Shared\Http\Middleware;

use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ImpersonationContext;
use Closure;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class EndFailedImpersonation
{
    public const string REASON = 'The super administrator account could not be restored, so the session was signed out.';

    public function __construct(
        private ImpersonationContext $impersonation,
        private AuthFactory $auth,
        private AuditRecorder $audit,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $impersonatorId = $this->impersonation->impersonatorId();

        $response = $next($request);

        $guard = $this->auth->guard();
        $user = $guard->user();

        if ($impersonatorId === null || ! $guard instanceof StatefulGuard || ! $user instanceof Actor || $guard->id() === $impersonatorId) {
            return $response;
        }

        $actor = $user->toActorData()->impersonatedBy($impersonatorId);

        $guard->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::AccountImpersonationEnded,
            actor: $actor,
            subject: AuditSubject::User,
            subjectId: $actor->id,
            reason: self::REASON,
        ));

        return redirect()->route('filament.admin.auth.login');
    }
}
