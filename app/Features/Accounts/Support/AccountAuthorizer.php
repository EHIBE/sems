<?php

declare(strict_types=1);

namespace App\Features\Accounts\Support;

use App\Features\Accounts\Models\User;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Access\Gate;

final readonly class AccountAuthorizer
{
    public function __construct(
        private Gate $gate,
        private AuditRecorder $audit,
    ) {}

    public function authorize(ActorData $actor, string $ability, User|string $target): void
    {
        try {
            $this->gate->forUser($actor)->authorize($ability, $target);
        } catch (AuthorizationException $authorizationException) {
            $this->deny($actor, $ability, $target);

            throw $authorizationException;
        }
    }

    public function deny(ActorData $actor, string $ability, User|string $target): void
    {
        $this->audit->execute(new AuditEntryData(
            action: AuditAction::AuthDenied,
            actor: $actor,
            subject: AuditSubject::User,
            subjectId: $target instanceof User ? $target->id : null,
            reason: 'Denied accounts ability: '.$ability,
        ));
    }
}
