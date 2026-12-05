<?php

declare(strict_types=1);

namespace App\Features\Standings\Actions;

use App\Features\Events\DTOs\EventData;
use App\Features\Standings\DTOs\DeductionReportData;
use App\Features\Standings\Enums\DeductionReportStatus;
use App\Features\Standings\Events\SegmentDeductionsChanged;
use App\Features\Standings\Exceptions\DeductionReportStateException;
use App\Features\Standings\Models\Addition;
use App\Features\Standings\Models\Deduction;
use App\Features\Standings\Models\DeductionReport;
use App\Features\Standings\Policies\StandingsAccess;
use App\Features\Standings\Support\DeductionReportRules;
use App\Features\Standings\Support\DeliberationRules;
use App\Features\Standings\Support\StandingsAuthorizer;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(StandingsAccess::DELIBERATE_ABILITY)]
final readonly class ReopenDeductionReportAction
{
    public function __construct(
        private StandingsAuthorizer $authorizer,
        private DeductionReportRules $rules,
        private DeliberationRules $deliberation,
        private RemoveDeductionAction $remove,
        private RemoveAdditionAction $removeAddition,
        private ConnectionInterface $database,
        private Dispatcher $dispatcher,
    ) {}

    public function execute(ActorData $actor, int $editionId, int $reportId, string $reason): DeductionReport
    {
        $this->authorizer->authorizeDeductionReview($actor, $editionId);

        $trimmed = $this->deliberation->reason($reason, DeductionReportData::MINIMUM_REASON_LENGTH, DeductionReportData::MAXIMUM_REASON_LENGTH);

        /** @var DeductionReport $report */
        $report = $this->database->transaction(fn (): DeductionReport => $this->reopen($actor, $editionId, $reportId, $trimmed));

        return $report;
    }

    private function reopen(ActorData $actor, int $editionId, int $reportId, string $reason): DeductionReport
    {
        $this->rules->assertOpen($editionId);

        $report = $this->rules->lockedReport($editionId, $reportId);

        if ($report->status !== DeductionReportStatus::Approved) {
            throw DeductionReportStateException::notApproved($report->status);
        }

        if ($report->isAddition()) {
            $addition = Addition::query()->where('deduction_report_id', $report->id)->whereNull('removed_at')->first();

            if ($addition instanceof Addition) {
                $this->removeAddition->execute($actor, $editionId, $addition->id, $reason);
            }

            $this->rules->reopen($actor, $report, $reason);

            return $report;
        }

        $segment = $this->rules->segmentOf($report);

        if ($segment instanceof EventData) {
            $this->rules->assertCrownOpen($segment);
            $this->rules->reopen($actor, $report, $reason);
            $this->dispatcher->dispatch(new SegmentDeductionsChanged($editionId, $segment->id));

            return $report;
        }

        $deduction = $report->activeDeduction()->first();

        if ($deduction instanceof Deduction) {
            $this->remove->execute($actor, $editionId, $deduction->id, $reason);

            return $report->refresh();
        }

        $this->rules->reopen($actor, $report, $reason);

        return $report;
    }
}
