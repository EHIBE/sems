<?php

declare(strict_types=1);

namespace App\Features\Standings\Actions;

use App\Features\Standings\DTOs\DeductionData;
use App\Features\Standings\Enums\DeliberationStatus;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Exceptions\DeliberationStateException;
use App\Features\Standings\Exceptions\ForbiddenException;
use App\Features\Standings\Exceptions\InvalidDeductionException;
use App\Features\Standings\Models\Addition;
use App\Features\Standings\Models\AwardWinner;
use App\Features\Standings\Models\Deduction;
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

#[RequiresAbility(StandingsAccess::DELIBERATE_ABILITY)]
final readonly class FinalizeDeliberationAction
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

    public function execute(ActorData $actor, int $editionId, string $note): Deliberation
    {
        $this->authorizer->authorizeDeliberation($actor, $editionId);

        $finalizedBy = $actor->id ?? throw ForbiddenException::forDeliberation();
        $trimmed = trim($note);

        if (mb_strlen($trimmed) < DeductionData::MINIMUM_NOTE_LENGTH) {
            throw InvalidDeductionException::noteTooShort(DeductionData::MINIMUM_NOTE_LENGTH);
        }

        /** @var Deliberation $deliberation */
        $deliberation = $this->database->transaction(fn (): Deliberation => $this->finalize($actor, $finalizedBy, $editionId, $trimmed));

        return $deliberation;
    }

    private function finalize(ActorData $actor, int $finalizedBy, int $editionId, string $note): Deliberation
    {
        $this->rules->assertActiveEdition($editionId);

        $deliberation = $this->rules->openDeliberation($editionId);

        $this->rules->assertEveryEventLocked($editionId);

        $pending = $this->reports->pendingLabels($editionId);

        if ($pending !== []) {
            throw DeliberationStateException::pendingDeductionReports($pending);
        }

        $breaches = $this->rules->breaches($actor, $deliberation);

        if ($breaches !== []) {
            throw DeliberationStateException::deductionsExceedPoints($breaches);
        }

        $active = Deduction::query()->where('deliberation_id', $deliberation->id)->whereNull('removed_at');
        $count = (clone $active)->count();
        $tenths = (int) $active->sum('points_tenths');

        $deliberation->update([
            'status' => DeliberationStatus::Finalized,
            'finalized_at' => $this->clock->now(),
            'finalized_by' => $finalizedBy,
            'finalize_note' => $note,
        ]);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::DeliberationFinalized,
            actor: $actor,
            subject: AuditSubject::Deliberation,
            subjectId: $deliberation->id,
            editionId: $editionId,
            before: ['status' => DeliberationStatus::InDeliberation->value],
            after: [
                'status' => DeliberationStatus::Finalized->value,
                'deductions' => $count,
                'deducted_tenths' => $tenths,
                'additions' => Addition::query()->where('edition_id', $editionId)->whereNull('removed_at')->count(),
                'award_winners' => AwardWinner::query()->where('deliberation_id', $deliberation->id)->whereNull('removed_at')->count(),
            ],
            reason: $note,
        ));

        $this->recompute->execute($actor, $editionId, StandingView::Official, StandingView::Projected, StandingView::Released);

        return $deliberation;
    }
}
