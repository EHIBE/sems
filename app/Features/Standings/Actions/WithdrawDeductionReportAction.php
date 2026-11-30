<?php

declare(strict_types=1);

namespace App\Features\Standings\Actions;

use App\Features\Standings\Enums\DeductionReportStatus;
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
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(StandingsAccess::REPORT_DEDUCTION_ABILITY)]
final readonly class WithdrawDeductionReportAction
{
    public function __construct(
        private StandingsAuthorizer $authorizer,
        private DeductionReportRules $rules,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, int $editionId, int $reportId): DeductionReport
    {
        $this->authorizer->authorizeDeductionReport($actor, $editionId);

        /** @var DeductionReport $report */
        $report = $this->database->transaction(fn (): DeductionReport => $this->withdraw($actor, $editionId, $reportId));

        return $report;
    }

    private function withdraw(ActorData $actor, int $editionId, int $reportId): DeductionReport
    {
        $this->rules->assertOpen($editionId);

        $report = $this->rules->lockedOwnPendingReport($actor, $editionId, $reportId);
        $report->update(['status' => DeductionReportStatus::Withdrawn]);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::DeductionReportWithdrawn,
            actor: $actor,
            subject: AuditSubject::DeductionReport,
            subjectId: $report->id,
            editionId: $editionId,
            before: ['status' => DeductionReportStatus::Pending->value],
            after: ['status' => DeductionReportStatus::Withdrawn->value],
        ));

        return $report;
    }
}
