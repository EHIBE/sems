<?php

declare(strict_types=1);

namespace App\Features\Standings\Actions;

use App\Features\Standings\DTOs\DeductionData;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Exceptions\ForbiddenException;
use App\Features\Standings\Exceptions\InvalidDeductionException;
use App\Features\Standings\Models\Deduction;
use App\Features\Standings\Policies\StandingsAccess;
use App\Features\Standings\Support\DeliberationRules;
use App\Features\Standings\Support\StandingsAuthorizer;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(StandingsAccess::DELIBERATE_ABILITY)]
final readonly class RecordDeductionAction
{
    public function __construct(
        private StandingsAuthorizer $authorizer,
        private DeliberationRules $rules,
        private RecomputeStandingsAction $recompute,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, DeductionData $data): Deduction
    {
        $this->authorizer->authorizeDeliberation($actor, $data->editionId);

        $recordedBy = $actor->id ?? throw ForbiddenException::forDeliberation();
        $reason = $this->rules->reason($data->reason, DeductionData::MINIMUM_REASON_LENGTH, DeductionData::MAXIMUM_REASON_LENGTH);

        if ($data->pointsTenths <= 0) {
            throw InvalidDeductionException::amountNotPositive();
        }

        /** @var Deduction $deduction */
        $deduction = $this->database->transaction(fn (): Deduction => $this->record($actor, $recordedBy, $data, $reason));

        return $deduction;
    }

    private function record(ActorData $actor, int $recordedBy, DeductionData $data, string $reason): Deduction
    {
        $this->rules->assertActiveEdition($data->editionId);

        $deliberation = $this->rules->openDeliberation($data->editionId);

        $this->rules->assertWithinPoints($actor, $deliberation, $data);

        $deduction = Deduction::query()->create([
            'edition_id' => $data->editionId,
            'deliberation_id' => $deliberation->id,
            'deduction_report_id' => $data->deductionReportId,
            'event_id' => $data->eventId,
            'category_id' => $data->categoryId,
            'team_id' => $data->teamId,
            'points_tenths' => $data->pointsTenths,
            'reason' => $reason,
            'recorded_by' => $recordedBy,
        ]);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::DeductionRecorded,
            actor: $actor,
            subject: AuditSubject::Deduction,
            subjectId: $deduction->id,
            editionId: $data->editionId,
            after: [
                'event_id' => $data->eventId,
                ...($data->categoryId === null ? [] : ['category_id' => $data->categoryId]),
                'team_id' => $data->teamId,
                'points_tenths' => $data->pointsTenths,
                ...($data->deductionReportId === null ? [] : ['deduction_report_id' => $data->deductionReportId]),
            ],
            reason: $reason,
        ));

        $this->recompute->execute($actor, $data->editionId, StandingView::Projected);

        return $deduction;
    }
}
