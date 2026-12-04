<?php

declare(strict_types=1);

namespace App\Features\Standings\Actions;

use App\Features\Standings\DTOs\DeductionData;
use App\Features\Standings\Enums\DeductionReportStatus;
use App\Features\Standings\Enums\DeliberationStatus;
use App\Features\Standings\Enums\ReportDirection;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Exceptions\DeliberationStateException;
use App\Features\Standings\Exceptions\ForbiddenException;
use App\Features\Standings\Exceptions\InvalidDeductionException;
use App\Features\Standings\Models\DeductionReport;
use App\Features\Standings\Models\Deliberation;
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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;

#[RequiresAbility(StandingsAccess::DELIBERATE_ABILITY)]
final readonly class StartDeliberationAction
{
    public const string NOT_COUNTED = 'Not counted when the final deliberation started.';

    private const int ATTEMPTS = 2;

    public function __construct(
        private StandingsAuthorizer $authorizer,
        private DeliberationRules $rules,
        private DeductionReportRules $reports,
        private RecordDeductionAction $record,
        private RecomputeStandingsAction $recompute,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
        private Clock $clock,
    ) {}

    public function execute(ActorData $actor, int $editionId): Deliberation
    {
        $this->authorizer->authorizeDeliberation($actor, $editionId);

        $startedBy = $actor->id ?? throw ForbiddenException::forDeliberation();

        try {
            /** @var Deliberation $deliberation */
            $deliberation = $this->database->transaction(fn (): Deliberation => $this->start($actor, $startedBy, $editionId), self::ATTEMPTS);
        } catch (UniqueConstraintViolationException) {
            throw DeliberationStateException::alreadyStarted($editionId);
        }

        return $deliberation;
    }

    private function start(ActorData $actor, int $startedBy, int $editionId): Deliberation
    {
        $this->rules->assertActiveEdition($editionId);

        if (Deliberation::lockedFor($editionId) instanceof Deliberation) {
            throw DeliberationStateException::alreadyStarted($editionId);
        }

        $this->rules->assertEveryEventLocked($editionId);

        $deliberation = Deliberation::query()->create([
            'edition_id' => $editionId,
            'status' => DeliberationStatus::InDeliberation,
            'started_at' => $this->clock->now(),
            'started_by' => $startedBy,
        ]);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::DeliberationStarted,
            actor: $actor,
            subject: AuditSubject::Deliberation,
            subjectId: $deliberation->id,
            editionId: $editionId,
            before: ['status' => DeliberationStatus::NotStarted->value],
            after: ['status' => DeliberationStatus::InDeliberation->value],
        ));

        $this->applyApprovedReports($actor, $editionId);
        $this->recompute->execute($actor, $editionId, StandingView::Official, StandingView::Projected);

        return $deliberation;
    }

    private function applyApprovedReports(ActorData $actor, int $editionId): void
    {
        $segmentIds = $this->reports->segmentIds($editionId);
        $reports = DeductionReport::query()
            ->where('edition_id', $editionId)
            ->where('status', DeductionReportStatus::Approved)
            ->where('direction', ReportDirection::Deduction)
            ->where(static fn (Builder $query): Builder => $query->whereNull('event_id')->orWhereNotIn('event_id', $segmentIds))
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($reports as $report) {
            try {
                $this->record->execute($actor, new DeductionData($editionId, $report->event_id, $report->team_id, $report->points_tenths ?? 0, $report->reason(), $report->id, $report->category_id));
            } catch (InvalidDeductionException $invalidDeductionException) {
                $this->reports->reopen($actor, $report, self::NOT_COUNTED.' '.$invalidDeductionException->getMessage());
            }
        }
    }
}
