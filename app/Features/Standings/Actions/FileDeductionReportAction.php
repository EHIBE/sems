<?php

declare(strict_types=1);

namespace App\Features\Standings\Actions;

use App\Features\Standings\DTOs\DeductionReportData;
use App\Features\Standings\Enums\DeductionReportStatus;
use App\Features\Standings\Events\DeductionReported;
use App\Features\Standings\Exceptions\ForbiddenException;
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
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(StandingsAccess::REPORT_DEDUCTION_ABILITY)]
final readonly class FileDeductionReportAction
{
    public function __construct(
        private StandingsAuthorizer $authorizer,
        private DeductionReportRules $rules,
        private DeductionReportPhotos $photos,
        private AuditRecorder $audit,
        private Dispatcher $dispatcher,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, DeductionReportData $data): DeductionReport
    {
        $this->authorizer->authorizeDeductionReport($actor, $data->editionId);

        $filedBy = $actor->id ?? throw ForbiddenException::forDeductionReport();
        $text = $this->rules->assertInput($data, photosRequired: ! $data->direction->isAddition());

        return $this->photos->storing($data->editionId, $data->photos, function (array $stored) use ($actor, $filedBy, $data, $text): DeductionReport {
            /** @var DeductionReport $report */
            $report = $this->database->transaction(fn (): DeductionReport => $this->file($actor, $filedBy, $data, $text, $stored));

            return $report;
        });
    }

    /**
     * @param  array{guideline_article: string, note: string}  $text
     * @param  list<StoredPhoto>  $stored
     */
    private function file(ActorData $actor, int $filedBy, DeductionReportData $data, array $text, array $stored): DeductionReport
    {
        $this->rules->assertOpen($data->editionId);
        $this->rules->assertScope($data);

        $report = DeductionReport::query()->create([
            'edition_id' => $data->editionId,
            'direction' => $data->direction,
            'event_id' => $data->eventId,
            'category_id' => $data->categoryId,
            'team_id' => $data->teamId,
            'round_id' => $data->roundId,
            ...$data->amountColumns(),
            'guideline_article' => $text['guideline_article'],
            'note' => $text['note'],
            'occurred_at' => $data->occurredAt,
            'status' => DeductionReportStatus::Pending,
            'filed_by' => $filedBy,
        ]);

        $this->photos->attach($report, $stored);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::DeductionReportFiled,
            actor: $actor,
            subject: AuditSubject::DeductionReport,
            subjectId: $report->id,
            editionId: $data->editionId,
            after: [
                ...($data->direction->isAddition() ? ['direction' => $data->direction->value] : []),
                'event_id' => $data->eventId,
                ...($data->categoryId === null ? [] : ['category_id' => $data->categoryId]),
                'team_id' => $data->teamId,
                'round_id' => $data->roundId,
                ...$report->amountAudit(),
                'guideline_article' => $text['guideline_article'],
                'photos' => count($stored),
                'status' => DeductionReportStatus::Pending->value,
            ],
        ));

        $this->dispatcher->dispatch(new DeductionReported($data->editionId, $data->eventId, $data->teamId, $report->id, $report->points_tenths ?? 0, $text['guideline_article'], $report->percent_hundredths, $data->categoryId, $data->direction->isAddition()));

        return $report;
    }
}
