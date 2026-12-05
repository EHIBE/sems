<?php

declare(strict_types=1);

namespace App\Features\Settings\Actions;

use App\Features\Settings\Enums\TicketStatus;
use App\Features\Settings\Events\HelpTicketAnswered;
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
use App\Shared\Support\Clock;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Connection;

#[RequiresAbility(HelpTicketAccess::REPLY_ABILITY)]
final readonly class ReplyToHelpTicketAction
{
    public function __construct(
        private HelpTicketAuthorizer $authorizer,
        private AuditRecorder $audit,
        private Dispatcher $dispatcher,
        private Clock $clock,
        private Connection $database,
    ) {}

    public function execute(ActorData $actor, int $ticketId, string $reply): HelpTicket
    {
        $this->authorizer->authorize($actor, 'reply', HelpTicketAccess::REPLY_ABILITY, $ticketId);

        if ($reply === '' || mb_strlen($reply) > HelpTicket::MESSAGE_MAX_LENGTH || preg_match('/[^\P{Cc}\r\n\t]/u', $reply) !== 0) {
            throw InvalidHelpTicketException::message();
        }

        return $this->database->transaction(function () use ($actor, $ticketId, $reply): HelpTicket {
            $ticket = HelpTicket::query()->lockForUpdate()->find($ticketId);

            if (! $ticket instanceof HelpTicket) {
                throw InvalidHelpTicketException::notFound();
            }

            if ($ticket->status === TicketStatus::Closed) {
                throw InvalidHelpTicketException::closed();
            }

            $before = $ticket->auditValues();
            $ticket->reply = $reply;
            $ticket->status = TicketStatus::Answered;
            $ticket->replied_by = (int) $actor->id;
            $ticket->replied_at = $this->clock->now();
            $ticket->save();

            $this->audit->execute(new AuditEntryData(
                action: AuditAction::HelpTicketAnswered,
                actor: $actor,
                subject: AuditSubject::HelpTicket,
                subjectId: $ticket->id,
                before: $before,
                after: $ticket->auditValues(),
            ));

            $this->dispatcher->dispatch(new HelpTicketAnswered($ticket->id, $ticket->requester_id, $ticket->panel, $ticket->subject));

            return $ticket;
        });
    }
}
