<?php

declare(strict_types=1);

namespace App\Features\Settings\Support;

use App\Features\Settings\Exceptions\ForbiddenException;
use App\Features\Settings\Models\HelpTicket;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use Illuminate\Contracts\Auth\Access\Gate;

final readonly class HelpTicketAuthorizer
{
    public function __construct(
        private Gate $gate,
        private AuditRecorder $audit,
    ) {}

    public function authorize(ActorData $actor, string $method, string $ability, ?int $ticketId = null): void
    {
        if ($this->gate->forUser($actor)->allows($method, HelpTicket::class)) {
            return;
        }

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::AuthDenied,
            actor: $actor,
            subject: AuditSubject::HelpTicket,
            subjectId: $ticketId,
            reason: $ability,
        ));

        throw ForbiddenException::forHelpTicket();
    }
}
