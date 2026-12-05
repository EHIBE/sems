<?php

declare(strict_types=1);

namespace App\Features\Standings\Support;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Standings\Exceptions\ForbiddenException;
use App\Features\Standings\Models\DeductionReport;
use App\Features\Standings\Models\StandingSnapshot;
use App\Features\Standings\Policies\StandingsAccess;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use Illuminate\Contracts\Auth\Access\Gate;

final readonly class StandingsAuthorizer
{
    public function __construct(
        private Gate $gate,
        private AuditRecorder $audit,
        private CurrentEdition $editions,
    ) {}

    public function authorizeRecompute(ActorData $actor, int $editionId): void
    {
        if ($this->gate->forUser($actor)->allows('recompute', StandingSnapshot::class)) {
            return;
        }

        $this->deny($actor, StandingsAccess::RECOMPUTE_ABILITY, $editionId);

        throw ForbiddenException::forRecompute();
    }

    public function authorizeTieDecision(ActorData $actor, int $editionId): void
    {
        if ($this->gate->forUser($actor)->allows('recordTieDecision', StandingSnapshot::class)) {
            return;
        }

        $this->deny($actor, StandingsAccess::DECIDE_TIE_ABILITY, $editionId);

        throw ForbiddenException::forTieDecision();
    }

    public function authorizeDeliberation(ActorData $actor, int $editionId): void
    {
        if ($this->gate->forUser($actor)->allows('deliberate', StandingSnapshot::class)) {
            return;
        }

        $this->deny($actor, StandingsAccess::DELIBERATE_ABILITY, $editionId, AuditSubject::Deliberation);

        throw ForbiddenException::forDeliberation();
    }

    public function authorizeAward(ActorData $actor, int $editionId): void
    {
        if ($this->gate->forUser($actor)->allows('award', StandingSnapshot::class)) {
            return;
        }

        $this->deny($actor, StandingsAccess::AWARD_ABILITY, $editionId, AuditSubject::Addition);

        throw ForbiddenException::forAward();
    }

    public function authorizeAwardCatalogue(ActorData $actor, int $editionId): void
    {
        if ($this->gate->forUser($actor)->allows('manageAwards', StandingSnapshot::class)) {
            return;
        }

        $this->deny($actor, StandingsAccess::MANAGE_AWARDS_ABILITY, $editionId, AuditSubject::Award);

        throw ForbiddenException::forAwardCatalogue();
    }

    public function authorizeAwardWinner(ActorData $actor, int $editionId): void
    {
        if ($this->gate->forUser($actor)->allows('assignAwardWinner', StandingSnapshot::class)) {
            return;
        }

        $this->deny($actor, StandingsAccess::ASSIGN_AWARD_WINNER_ABILITY, $editionId, AuditSubject::AwardWinner);

        throw ForbiddenException::forAwardWinner();
    }

    public function authorizeDeductionReport(ActorData $actor, int $editionId): void
    {
        if ($this->gate->forUser($actor)->allows('create', DeductionReport::class)) {
            return;
        }

        $this->deny($actor, StandingsAccess::REPORT_DEDUCTION_ABILITY, $editionId, AuditSubject::DeductionReport);

        throw ForbiddenException::forDeductionReport();
    }

    public function authorizeDeductionReview(ActorData $actor, int $editionId): void
    {
        if ($this->gate->forUser($actor)->allows('review', DeductionReport::class)) {
            return;
        }

        $this->deny($actor, StandingsAccess::DELIBERATE_ABILITY, $editionId, AuditSubject::DeductionReport);

        throw ForbiddenException::forDeliberation();
    }

    public function authorizeReviewOfOthersReport(ActorData $actor, int $editionId, int $reportId): void
    {
        if (DeductionReport::query()->whereKey($reportId)->value('filed_by') !== $actor->id) {
            return;
        }

        $this->deny($actor, StandingsAccess::DELIBERATE_ABILITY, $editionId, AuditSubject::DeductionReport);

        throw ForbiddenException::ownReport();
    }

    public function authorizeDeductionReportView(ActorData $actor): void
    {
        if ($this->gate->forUser($actor)->allows('viewAny', DeductionReport::class)) {
            return;
        }

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::AuthDenied,
            actor: $actor,
            subject: AuditSubject::DeductionReport,
            reason: StandingsAccess::VIEW_DEDUCTION_REPORTS_ABILITY,
        ));

        throw ForbiddenException::forDeductionReportView();
    }

    private function deny(ActorData $actor, string $ability, int $editionId, AuditSubject $subject = AuditSubject::Standing): void
    {
        $this->audit->execute(new AuditEntryData(
            action: AuditAction::AuthDenied,
            actor: $actor,
            subject: $subject,
            editionId: $this->editions->find($editionId) instanceof EditionData ? $editionId : null,
            reason: $ability,
        ));
    }
}
