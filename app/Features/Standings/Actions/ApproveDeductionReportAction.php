<?php

declare(strict_types=1);

namespace App\Features\Standings\Actions;

use App\Features\Standings\DTOs\DeductionData;
use App\Features\Standings\Enums\DeductionReportStatus;
use App\Features\Standings\Enums\DeliberationStatus;
use App\Features\Standings\Exceptions\ForbiddenException;
use App\Features\Standings\Models\DeductionReport;
use App\Features\Standings\Policies\StandingsAccess;
use App\Features\Standings\Support\DeductionReportRules;
use App\Features\Standings\Support\StandingsAuthorizer;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Support\Clock;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(StandingsAccess::DELIBERATE_ABILITY)]
final readonly class ApproveDeductionReportAction
{
    public function __construct(
        private StandingsAuthorizer $authorizer,
        private DeductionReportRules $rules,
        private RecordDeductionAction $record,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
        private Clock $clock,
    ) {}

    public function execute(ActorData $actor, int $editionId, int $reportId): DeductionReport
    {
        $this->authorizer->authorizeDeductionReview($actor, $editionId);

        $reviewedBy = $actor->id ?? throw ForbiddenException::forDeliberation();

        /** @var DeductionReport $report */
        $report = $this->database->transaction(fn (): DeductionReport => $this->approve($actor, $reviewedBy, $editionId, $reportId));

        return $report;
    }

    private function approve(ActorData $actor, int $reviewedBy, int $editionId, int $reportId): DeductionReport
    {
        $deliberation = $this->rules->assertOpen($editionId);
        $report = $this->rules->lockedReport($editionId, $reportId);

        $this->rules->assertPending($report);

        $deductionId = $deliberation?->status === DeliberationStatus::InDeliberation
            ? $this->record->execute($actor, new DeductionData($editionId, $report->event_id, $report->team_id, $report->points_tenths, $report->reason(), $report->id))->id
            : null;

        $report->update([
            'status' => DeductionReportStatus::Approved,
            'reviewed_by' => $reviewedBy,
            'reviewed_at' => $this->clock->now(),
            'review_reason' => null,
        ]);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::DeductionReportApproved,
            actor: $actor,
            subject: AuditSubject::DeductionReport,
            subjectId: $report->id,
            editionId: $editionId,
            before: ['status' => DeductionReportStatus::Pending->value],
            after: [
                'status' => DeductionReportStatus::Approved->value,
                'event_id' => $report->event_id,
                'team_id' => $report->team_id,
                'points_tenths' => $report->points_tenths,
                'deduction_id' => $deductionId,
            ],
        ));

        return $report;
    }
}
