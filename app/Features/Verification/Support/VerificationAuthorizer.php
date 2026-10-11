<?php

declare(strict_types=1);

namespace App\Features\Verification\Support;

use App\Features\Verification\Exceptions\ForbiddenException;
use App\Features\Verification\Models\Decision;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use Illuminate\Contracts\Auth\Access\Gate;

final readonly class VerificationAuthorizer
{
    public function __construct(
        private Gate $gate,
        private AuditRecorder $audit,
    ) {}

    public function authorize(
        ActorData $actor,
        string $method,
        string $ability,
        AuditSubject $subject,
        ?int $subjectId,
        ?int $editionId = null,
    ): int {
        if ($actor->id !== null && $this->gate->forUser($actor)->allows($method, Decision::class)) {
            return $actor->id;
        }

        $this->deny($actor, $subject, $subjectId, $editionId, $ability);

        throw ForbiddenException::notAllowed();
    }

    public function authorizeSystem(ActorData $actor, string $method, string $ability): void
    {
        if ($this->gate->forUser($actor)->allows($method, Decision::class)) {
            return;
        }

        $this->deny($actor, AuditSubject::ResultVersion, null, null, $ability);

        throw ForbiddenException::notAllowed();
    }

    private function deny(ActorData $actor, AuditSubject $subject, ?int $subjectId, ?int $editionId, string $ability): void
    {
        $this->audit->execute(new AuditEntryData(
            action: AuditAction::AuthDenied,
            actor: $actor,
            subject: $subject,
            subjectId: $subjectId,
            editionId: $editionId,
            reason: $ability,
        ));
    }
}
