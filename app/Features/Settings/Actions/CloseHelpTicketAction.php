<?php

declare(strict_types=1);

namespace App\Features\Settings\Actions;

use App\Features\Settings\Enums\TicketStatus;
use App\Features\Settings\Exceptions\InvalidHelpTicketException;
use App\Features\Settings\Models\HelpTicket;
use App\Features\Settings\Policies\HelpTicketAccess;
use App\Features\Settings\Support\HelpTicketAuthorizer;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Database\Connection;

#[RequiresAbility(HelpTicketAccess::CLOSE_ABILITY)]
final readonly class CloseHelpTicketAction
{
    public function __construct(
        private HelpTicketAuthorizer $authorizer,
        private AuditRecorder $audit,
        private Connection $database,
    ) {}

    public function execute(ActorData $actor, int $ticketId): HelpTicket
    {
        $this->authorizer->authorize($actor, 'close', HelpTicketAccess::CLOSE_ABILITY, $ticketId);

        return $this->database->transaction(function () use ($actor, $ticketId): HelpTicket {
            $ticket = HelpTicket::query()->lockForUpdate()->find($ticketId);

            if (! $ticket instanceof HelpTicket) {
                throw InvalidHelpTicketException::notFound();
            }

            if ($ticket->status === TicketStatus::Closed) {
                return $ticket;
            }

            $before = $ticket->auditValues();
            $ticket->status = TicketStatus::Closed;
            $ticket->save();

            $this->audit->execute(new AuditEntryData(
                action: AuditAction::HelpTicketClosed,
                actor: $actor,
                subject: AuditSubject::HelpTicket,
                subjectId: $ticket->id,
                before: $before,
                after: $ticket->auditValues(),
            ));

            return $ticket;
        });
    }
}
