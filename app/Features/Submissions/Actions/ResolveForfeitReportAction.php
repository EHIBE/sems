<?php

declare(strict_types=1);

namespace App\Features\Submissions\Actions;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Submissions\DTOs\ForfeitReportData;
use App\Features\Submissions\Enums\ForfeitReportStatus;
use App\Features\Submissions\Exceptions\InvalidResultException;
use App\Features\Submissions\Exceptions\NotFoundException;
use App\Features\Submissions\Exceptions\VersionConflictException;
use App\Features\Submissions\Models\ForfeitReport;
use App\Features\Submissions\Policies\SubmissionAbilities;
use App\Features\Submissions\Support\SubmissionAuthorizer;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(SubmissionAbilities::RESOLVE_FORFEIT)]
final readonly class ResolveForfeitReportAction
{
    public function __construct(
        private SubmissionAuthorizer $authorizer,
        private EventCatalog $events,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, int $reportId, ForfeitReportStatus $status): ForfeitReportData
    {
        $this->authorizer->authorize($actor, 'resolve', ForfeitReport::class, AuditSubject::ForfeitReport, SubmissionAbilities::RESOLVE_FORFEIT, $reportId);

        if ($status === ForfeitReportStatus::Reported) {
            throw InvalidResultException::resolutionNotAllowed();
        }

        return $this->database->transaction(fn (): ForfeitReportData => $this->resolve($actor, $reportId, $status));
    }

    private function resolve(ActorData $actor, int $reportId, ForfeitReportStatus $status): ForfeitReportData
    {
        $report = ForfeitReport::query()->lockForUpdate()->find($reportId);

        if (! $report instanceof ForfeitReport) {
            throw NotFoundException::for('forfeit report');
        }

        if ($report->status !== ForfeitReportStatus::Reported) {
            throw VersionConflictException::alreadyResolved();
        }

        $report->status = $status;
        $report->save();

        $this->audit->execute(new AuditEntryData(
            action: $status === ForfeitReportStatus::Confirmed ? AuditAction::ForfeitConfirmed : AuditAction::ForfeitDismissed,
            actor: $actor,
            subject: AuditSubject::ForfeitReport,
            subjectId: $report->id,
            editionId: $this->events->find($report->event_id)?->editionId,
            before: ['status' => ForfeitReportStatus::Reported->value],
            after: ['status' => $status->value],
        ));

        return $report->toData();
    }
}
