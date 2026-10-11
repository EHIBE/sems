<?php

declare(strict_types=1);

namespace App\Features\Events\Support;

use App\Features\Events\Exceptions\ForbiddenException;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Database\Eloquent\Model;

final readonly class EventAuthorizer
{
    public function __construct(
        private Gate $gate,
        private AuditRecorder $audit,
    ) {}

    /**
     * @param  class-string<Model>|Model  $target
     */
    public function authorize(
        ActorData $actor,
        string $ability,
        string|Model $target,
        AuditSubject $subject,
        string $reason,
        ?int $subjectId = null,
        ?int $editionId = null,
    ): void {
        if ($this->gate->forUser($actor)->allows($ability, $target)) {
            return;
        }

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::AuthDenied,
            actor: $actor,
            subject: $subject,
            subjectId: $subjectId,
            editionId: $editionId,
            reason: $reason,
        ));

        throw new ForbiddenException;
    }
}
