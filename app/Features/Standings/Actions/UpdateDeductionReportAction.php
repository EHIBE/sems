<?php

declare(strict_types=1);

namespace App\Features\Standings\Actions;

use App\Features\Standings\DTOs\DeductionReportData;
use App\Features\Standings\Exceptions\InvalidDeductionReportException;
use App\Features\Standings\Models\DeductionReport;
use App\Features\Standings\Policies\StandingsAccess;
use App\Features\Standings\Support\DeductionReportPhotos;
use App\Features\Standings\Support\DeductionReportRules;
use App\Features\Standings\Support\StandingsAuthorizer;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Media\StoredPhoto;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(StandingsAccess::REPORT_DEDUCTION_ABILITY)]
final readonly class UpdateDeductionReportAction
{
    public function __construct(
        private StandingsAuthorizer $authorizer,
        private DeductionReportRules $rules,
        private DeductionReportPhotos $photos,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, int $reportId, DeductionReportData $data): DeductionReport
    {
        $this->authorizer->authorizeDeductionReport($actor, $data->editionId);

        $text = $this->rules->assertInput($data, photosRequired: false);

        return $this->photos->storing($data->editionId, $data->photos, function (array $stored) use ($actor, $reportId, $data, $text): DeductionReport {
            /** @var DeductionReport $report */
            $report = $this->database->transaction(fn (): DeductionReport => $this->update($actor, $reportId, $data, $text, $stored));

            return $report;
        });
    }

    /**
     * @param  array{guideline_article: string, note: string}  $text
     * @param  list<StoredPhoto>  $stored
     */
    private function update(ActorData $actor, int $reportId, DeductionReportData $data, array $text, array $stored): DeductionReport
    {
        $this->rules->assertOpen($data->editionId);

        $report = $this->rules->lockedOwnPendingReport($actor, $data->editionId, $reportId);

        if ($report->direction !== $data->direction) {
            throw InvalidDeductionReportException::directionLocked();
        }

        $this->rules->assertScope($data);

        $before = $this->state($report);

        $report->update([
            'event_id' => $data->eventId,
            'category_id' => $data->categoryId,
            'team_id' => $data->teamId,
            'round_id' => $data->roundId,
            ...$data->amountColumns(),
            'guideline_article' => $text['guideline_article'],
            'note' => $text['note'],
            'occurred_at' => $data->occurredAt,
        ]);

        if ($stored !== []) {
            $this->photos->detachAll($report);
            $this->photos->attach($report, $stored);
        }

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::DeductionReportUpdated,
            actor: $actor,
            subject: AuditSubject::DeductionReport,
            subjectId: $report->id,
            editionId: $data->editionId,
            before: $before,
            after: [...$this->state($report), 'photos_replaced' => $stored !== []],
        ));

        return $report;
    }

    /**
     * @return array<string, int|string|null>
     */
    private function state(DeductionReport $report): array
    {
        return [
            'event_id' => $report->event_id,
            ...($report->category_id === null ? [] : ['category_id' => $report->category_id]),
            'team_id' => $report->team_id,
            'round_id' => $report->round_id,
            ...$report->amountAudit(),
            'guideline_article' => $report->guideline_article,
            'occurred_at' => $report->occurred_at->toIso8601String(),
        ];
    }
}
