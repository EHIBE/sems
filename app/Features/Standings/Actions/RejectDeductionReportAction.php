<?php

declare(strict_types=1);

namespace App\Features\Standings\Actions;

use App\Features\Standings\DTOs\DeductionReportData;
use App\Features\Standings\Enums\DeductionReportStatus;
use App\Features\Standings\Exceptions\ForbiddenException;
use App\Features\Standings\Models\DeductionReport;
use App\Features\Standings\Policies\StandingsAccess;
use App\Features\Standings\Support\DeductionReportRules;
use App\Features\Standings\Support\DeliberationRules;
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
final readonly class RejectDeductionReportAction
{
    public function __construct(
        private StandingsAuthorizer $authorizer,
        private DeductionReportRules $rules,
        private DeliberationRules $deliberation,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
        private Clock $clock,
    ) {}

    public function execute(ActorData $actor, int $editionId, int $reportId, string $reason): DeductionReport
    {
        $this->authorizer->authorizeDeductionReview($actor, $editionId);
        $this->authorizer->authorizeReviewOfOthersReport($actor, $editionId, $reportId);

        $reviewedBy = $actor->id ?? throw ForbiddenException::forDeliberation();
        $trimmed = $this->deliberation->reason($reason, DeductionReportData::MINIMUM_REASON_LENGTH, DeductionReportData::MAXIMUM_REASON_LENGTH);

        /** @var DeductionReport $report */
        $report = $this->database->transaction(fn (): DeductionReport => $this->reject($actor, $reviewedBy, $editionId, $reportId, $trimmed));

        return $report;
    }

    private function reject(ActorData $actor, int $reviewedBy, int $editionId, int $reportId, string $reason): DeductionReport
    {
        $this->rules->assertOpen($editionId);

        $report = $this->rules->lockedReport($editionId, $reportId);

        $this->rules->assertPending($report);
        $this->rules->assertNotOwn($actor, $report);

        $report->update([
            'status' => DeductionReportStatus::Rejected,
            'reviewed_by' => $reviewedBy,
            'reviewed_at' => $this->clock->now(),
            'review_reason' => $reason,
        ]);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::DeductionReportRejected,
            actor: $actor,
            subject: AuditSubject::DeductionReport,
            subjectId: $report->id,
            editionId: $editionId,
            before: ['status' => DeductionReportStatus::Pending->value],
            after: ['status' => DeductionReportStatus::Rejected->value],
            reason: $reason,
        ));

        return $report;
    }
}
