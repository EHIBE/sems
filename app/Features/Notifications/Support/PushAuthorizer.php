<?php

declare(strict_types=1);

namespace App\Features\Notifications\Support;

use App\Features\Notifications\Exceptions\ForbiddenException;
use App\Features\Notifications\Models\PushSubscription;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use Illuminate\Contracts\Auth\Access\Gate;

final readonly class PushAuthorizer
{
    public function __construct(
        private Gate $gate,
        private AuditRecorder $audit,
    ) {}

    public function authorize(ActorData $actor, string $reason): void
    {
        if ($this->gate->forUser($actor)->allows('manage', PushSubscription::class)) {
            return;
        }

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::AuthDenied,
            actor: $actor,
            subject: AuditSubject::PushSubscription,
            reason: $reason,
        ));

        throw ForbiddenException::notAllowed();
    }
}
