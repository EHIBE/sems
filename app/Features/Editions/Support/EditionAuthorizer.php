<?php

declare(strict_types=1);

namespace App\Features\Editions\Support;

use App\Features\Editions\Exceptions\ForbiddenException;
use App\Features\Editions\Models\Edition;
use App\Features\Editions\Models\EditionCategoryWeight;
use App\Features\Editions\Models\TieBreakRule;
use App\Features\Editions\Policies\EditionPolicy;
use App\Features\Editions\Policies\OverallScoringPolicy;
use App\Features\Editions\Policies\TieBreakRulePolicy;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use Illuminate\Contracts\Auth\Access\Gate;

final readonly class EditionAuthorizer
{
    public function __construct(
        private Gate $gate,
        private AuditRecorder $audit,
    ) {}

    public function authorizeEdition(ActorData $actor, string $ability, ?int $editionId = null): void
    {
        if ($this->gate->forUser($actor)->allows($ability, Edition::class)) {
            return;
        }

        $this->deny($actor, EditionPolicy::MANAGE_ABILITY.': '.$ability, $editionId);

        throw ForbiddenException::forEditionManagement();
    }

    public function authorizeTieBreakRules(ActorData $actor, int $editionId): void
    {
        if ($this->gate->forUser($actor)->allows('update', TieBreakRule::class)) {
            return;
        }

        $this->deny($actor, TieBreakRulePolicy::MANAGE_ABILITY, $editionId);

        throw ForbiddenException::forTieBreakRules();
    }

    public function authorizeOverallScoring(ActorData $actor, int $editionId): void
    {
        if ($this->gate->forUser($actor)->allows('update', EditionCategoryWeight::class)) {
            return;
        }

        $this->deny($actor, OverallScoringPolicy::MANAGE_ABILITY, $editionId);

        throw ForbiddenException::forOverallScoring();
    }

    public function recordLockedOverallScoring(ActorData $actor, int $editionId): void
    {
        $this->deny($actor, OverallScoringPolicy::MANAGE_ABILITY.': locked after an approved result', $editionId);
    }

    private function deny(ActorData $actor, string $reason, ?int $editionId): void
    {
        $this->audit->execute(new AuditEntryData(
            action: AuditAction::AuthDenied,
            actor: $actor,
            subject: AuditSubject::Edition,
            subjectId: $editionId,
            reason: $reason,
        ));
    }
}
