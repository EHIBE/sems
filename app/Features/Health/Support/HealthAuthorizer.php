<?php

declare(strict_types=1);

namespace App\Features\Health\Support;

use App\Features\Health\DTOs\HealthCardData;
use App\Features\Health\Exceptions\ForbiddenException;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use Illuminate\Contracts\Auth\Access\Gate;

final readonly class HealthAuthorizer
{
    public function __construct(
        private Gate $gate,
        private AuditRecorder $audit,
    ) {}

    public function authorize(
        ActorData $actor,
        string $gateAbility,
        string $ability,
        string $phrase,
        ?AuditSubject $subject = null,
        ?int $subjectId = null,
    ): void {
        if ($this->gate->forUser($actor)->allows($gateAbility, HealthCardData::class)) {
            return;
        }

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::AuthDenied,
            actor: $actor,
            subject: $subject,
            subjectId: $subjectId,
            reason: $ability,
        ));

        throw ForbiddenException::to($phrase);
    }
}
