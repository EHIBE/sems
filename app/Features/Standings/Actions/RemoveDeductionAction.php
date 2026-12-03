<?php

declare(strict_types=1);

namespace App\Features\Standings\Actions;

use App\Features\Standings\DTOs\DeductionData;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Exceptions\ForbiddenException;
use App\Features\Standings\Exceptions\InvalidDeductionException;
use App\Features\Standings\Models\Deduction;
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
final readonly class RemoveDeductionAction
{
    public function __construct(
        private StandingsAuthorizer $authorizer,
        private DeliberationRules $rules,
        private DeductionReportRules $reports,
        private RecomputeStandingsAction $recompute,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
        private Clock $clock,
    ) {}

    public function execute(ActorData $actor, int $editionId, int $deductionId, string $reason): Deduction
    {
        $this->authorizer->authorizeDeliberation($actor, $editionId);

        $removedBy = $actor->id ?? throw ForbiddenException::forDeliberation();
        $trimmed = $this->rules->reason($reason, DeductionData::MINIMUM_REASON_LENGTH, DeductionData::MAXIMUM_REASON_LENGTH);

        /** @var Deduction $deduction */
        $deduction = $this->database->transaction(fn (): Deduction => $this->remove($actor, $removedBy, $editionId, $deductionId, $trimmed));

        return $deduction;
    }

    private function remove(ActorData $actor, int $removedBy, int $editionId, int $deductionId, string $reason): Deduction
    {
        $this->rules->assertActiveEdition($editionId);

        $deliberation = $this->rules->openDeliberation($editionId);
        $deduction = Deduction::query()
            ->where('deliberation_id', $deliberation->id)
            ->whereNull('removed_at')
            ->lockForUpdate()
            ->find($deductionId);

        if (! $deduction instanceof Deduction) {
            throw InvalidDeductionException::notFound($deductionId);
        }

        $deduction->update([
            'removed_at' => $this->clock->now(),
            'removed_by' => $removedBy,
            'removal_reason' => $reason,
        ]);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::DeductionRemoved,
            actor: $actor,
            subject: AuditSubject::Deduction,
            subjectId: $deduction->id,
            editionId: $editionId,
            before: [
                'event_id' => $deduction->event_id,
                ...($deduction->category_id === null ? [] : ['category_id' => $deduction->category_id]),
                'team_id' => $deduction->team_id,
                'points_tenths' => $deduction->points_tenths,
                'active' => true,
            ],
            after: ['active' => false],
            reason: $reason,
        ));

        if ($deduction->deduction_report_id !== null) {
            $this->reports->reopen($actor, $this->reports->lockedReport($editionId, $deduction->deduction_report_id), $reason);
        }

        $this->recompute->execute($actor, $editionId, StandingView::Projected);

        return $deduction;
    }
}
