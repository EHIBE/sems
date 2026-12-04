<?php

declare(strict_types=1);

namespace App\Features\Settings\Actions;

use App\Features\Settings\DTOs\OpenHelpTicketData;
use App\Features\Settings\Events\HelpTicketOpened;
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
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Connection;

#[RequiresAbility(HelpTicketAccess::OPEN_ABILITY)]
final readonly class OpenHelpTicketAction
{
    public function __construct(
        private HelpTicketAuthorizer $authorizer,
        private AuditRecorder $audit,
        private Dispatcher $dispatcher,
        private Connection $database,
    ) {}

    public function execute(ActorData $actor, OpenHelpTicketData $input): HelpTicket
    {
        $this->authorizer->authorize($actor, 'create', HelpTicketAccess::OPEN_ABILITY);

        if ($input->subject === '' || mb_strlen($input->subject) > HelpTicket::SUBJECT_MAX_LENGTH || preg_match('/\p{Cc}/u', $input->subject) !== 0) {
            throw InvalidHelpTicketException::subject();
        }

        if ($input->message === '' || mb_strlen($input->message) > HelpTicket::MESSAGE_MAX_LENGTH || preg_match('/[^\P{Cc}\r\n\t]/u', $input->message) !== 0) {
            throw InvalidHelpTicketException::message();
        }

        return $this->database->transaction(function () use ($actor, $input): HelpTicket {
            $panel = (string) $actor->role?->panelId();
            $ticket = new HelpTicket([
                'requester_id' => (int) $actor->id,
                'requester_name' => mb_substr($actor->name, 0, 120),
                'panel' => $panel,
                'subject' => $input->subject,
                'message' => $input->message,
            ]);
            $ticket->save();
            $ticket->refresh();

            $this->audit->execute(new AuditEntryData(
                action: AuditAction::HelpTicketOpened,
                actor: $actor,
                subject: AuditSubject::HelpTicket,
                subjectId: $ticket->id,
                after: $ticket->auditValues(),
            ));

            $this->dispatcher->dispatch(new HelpTicketOpened($ticket->id, $ticket->requester_name, $panel, $ticket->subject));

            return $ticket;
        });
    }
}
