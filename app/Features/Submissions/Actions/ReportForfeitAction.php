<?php

declare(strict_types=1);

namespace App\Features\Submissions\Actions;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\EventData;
use App\Features\Submissions\DTOs\ForfeitReportData;
use App\Features\Submissions\DTOs\ReportForfeitData;
use App\Features\Submissions\Enums\ForfeitReportStatus;
use App\Features\Submissions\Events\ForfeitReported;
use App\Features\Submissions\Exceptions\InvalidResultException;
use App\Features\Submissions\Models\ForfeitReport;
use App\Features\Submissions\Policies\SubmissionAbilities;
use App\Features\Submissions\Support\SubmissionAuthorizer;
use App\Features\Submissions\Support\SubmissionPreconditions;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(SubmissionAbilities::REPORT_FORFEIT)]
final readonly class ReportForfeitAction
{
    public const int REASON_MIN_LENGTH = 3;

    public const int REASON_MAX_LENGTH = 1000;

    public function __construct(
        private SubmissionAuthorizer $authorizer,
        private SubmissionPreconditions $preconditions,
        private EventCatalog $events,
        private AuditRecorder $audit,
        private Dispatcher $dispatcher,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, ReportForfeitData $input): ForfeitReportData
    {
        $this->authorizer->authorize($actor, 'report', ForfeitReport::class, AuditSubject::ForfeitReport, SubmissionAbilities::REPORT_FORFEIT);

        $event = $this->preconditions->event($actor, $input->eventId);
        $reason = trim($input->reason);

        $this->guardInput($event, $input->eventEntryId, $reason);

        return $this->database->transaction(fn (): ForfeitReportData => $this->report($actor, $event, $input->eventEntryId, $reason));
    }

    private function guardInput(EventData $event, int $eventEntryId, string $reason): void
    {
        $errors = [];

        $entryIds = array_map(static fn (EntryData $entry): int => $entry->id, $this->events->entries($event->id));

        if (! in_array($eventEntryId, $entryIds, true)) {
            $errors['event_entry_id'] = ['This entry does not belong to the event.'];
        }

        $length = mb_strlen($reason);

        if ($length < self::REASON_MIN_LENGTH || $length > self::REASON_MAX_LENGTH) {
            $errors['reason'] = ['The reason must have from '.self::REASON_MIN_LENGTH.' to '.self::REASON_MAX_LENGTH.' characters.'];
        }

        if ($errors !== []) {
            throw InvalidResultException::withErrors($errors, 'The forfeit report cannot be saved.');
        }
    }

    private function report(ActorData $actor, EventData $event, int $eventEntryId, string $reason): ForfeitReportData
    {
        $report = new ForfeitReport;
        $report->fill([
            'event_id' => $event->id,
            'event_entry_id' => $eventEntryId,
            'reported_by' => (int) $actor->id,
            'reason' => $reason,
            'status' => ForfeitReportStatus::Reported,
        ]);
        $report->save();

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::ForfeitReported,
            actor: $actor,
            subject: AuditSubject::ForfeitReport,
            subjectId: $report->id,
            editionId: $event->editionId,
            after: ['event_id' => $event->id, 'event_entry_id' => $eventEntryId, 'status' => ForfeitReportStatus::Reported->value],
            reason: $reason,
        ));

        $this->dispatcher->dispatch(new ForfeitReported($event->editionId, $event->id, $report->id, $eventEntryId, (int) $actor->id));

        return $report->toData();
    }
}
