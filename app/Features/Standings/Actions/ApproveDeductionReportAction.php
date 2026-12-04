<?php

declare(strict_types=1);

namespace App\Features\Standings\Actions;

use App\Features\Events\DTOs\EventData;
use App\Features\Standings\DTOs\AdditionData;
use App\Features\Standings\DTOs\DeductionData;
use App\Features\Standings\Enums\DeductionReportStatus;
use App\Features\Standings\Enums\DeliberationStatus;
use App\Features\Standings\Events\SegmentDeductionsChanged;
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
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(StandingsAccess::DELIBERATE_ABILITY)]
final readonly class ApproveDeductionReportAction
{
    public function __construct(
        private StandingsAuthorizer $authorizer,
        private DeductionReportRules $rules,
        private RecordDeductionAction $record,
        private RecordAdditionAction $recordAddition,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
        private Clock $clock,
        private Dispatcher $dispatcher,
    ) {}

    public function execute(ActorData $actor, int $editionId, int $reportId): DeductionReport
    {
        $this->authorizer->authorizeDeductionReview($actor, $editionId);
        $this->authorizer->authorizeReviewOfOthersReport($actor, $editionId, $reportId);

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
        $this->rules->assertNotOwn($actor, $report);

        $segment = $report->isAddition() ? null : $this->rules->segmentOf($report);

        if ($segment instanceof EventData) {
            $this->rules->assertCrownOpen($segment);
        }

        $additionId = $report->isAddition() ? $this->addFor($actor, $report) : null;
        $deductionId = ! $report->isAddition() && ! $segment instanceof EventData && $deliberation?->status === DeliberationStatus::InDeliberation
            ? $this->record->execute($actor, new DeductionData($editionId, $report->event_id, $report->team_id, $report->points_tenths ?? 0, $report->reason(), $report->id, $report->category_id))->id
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
                ...($report->category_id === null ? [] : ['category_id' => $report->category_id]),
                'team_id' => $report->team_id,
                ...$report->amountAudit(),
                ...($additionId === null ? ['deduction_id' => $deductionId] : ['direction' => $report->direction->value, 'addition_id' => $additionId]),
            ],
        ));

        if ($segment instanceof EventData) {
            $this->dispatcher->dispatch(new SegmentDeductionsChanged($editionId, $segment->id));
        }

        return $report;
    }

    private function addFor(ActorData $actor, DeductionReport $report): int
    {
        return $this->recordAddition->execute($actor, new AdditionData(
            editionId: $report->edition_id,
            teamId: $report->team_id,
            pointsTenths: $report->points_tenths ?? 0,
            title: $report->guideline_article,
            awardedOn: $report->occurred_at->setTimezone(AdditionData::TIMEZONE)->toDateString(),
            eventId: $report->event_id,
            note: $report->note,
            deductionReportId: $report->id,
        ))->id;
    }
}
