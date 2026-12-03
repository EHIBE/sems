<?php

declare(strict_types=1);

namespace App\Features\Scoring\Policies;

use App\Features\Scoring\Exceptions\ForbiddenException;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;

final readonly class RoundAccess
{
    public const string MANAGE_ABILITY = 'scoring.manage_rounds';

    public const string DELETE_ABILITY = 'scoring.delete_rounds';

    public const string OFFICIAL_VERSION_ABILITY = 'scoring.set_official_round_version';

    public const string TIEBREAKER_ABILITY = 'scoring.add_tiebreaker_round';

    public const string LEAGUE_TIE_ABILITY = 'scoring.settle_league_tie';

    public function __construct(private AuditRecorder $audit) {}

    public function canRead(ActorData $actor): bool
    {
        return $actor->hasRole(Role::Admin, Role::Organizer, Role::Tabulator, Role::Publication);
    }

    public function canManage(ActorData $actor): bool
    {
        return $actor->hasRole(Role::Organizer, Role::Admin);
    }

    public function canDelete(ActorData $actor): bool
    {
        return $actor->hasRole(Role::Organizer);
    }

    public function canSetOfficialVersion(ActorData $actor): bool
    {
        return $actor->kind === ActorKind::System || $actor->hasRole(Role::Tabulator);
    }

    public function canAddTiebreaker(ActorData $actor): bool
    {
        return $actor->hasRole(Role::Tabulator);
    }

    public function canSettleLeagueTie(ActorData $actor): bool
    {
        return $actor->hasRole(Role::Tabulator);
    }

    public function authorizeLeagueTie(ActorData $actor, int $eventId): void
    {
        if ($this->canSettleLeagueTie($actor)) {
            return;
        }

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::AuthDenied,
            actor: $actor,
            subject: AuditSubject::Event,
            subjectId: $eventId,
            reason: self::LEAGUE_TIE_ABILITY,
        ));

        throw ForbiddenException::forLeagueTie();
    }

    public function authorizeTiebreaker(ActorData $actor, int $eventId): void
    {
        if ($this->canAddTiebreaker($actor)) {
            return;
        }

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::AuthDenied,
            actor: $actor,
            subject: AuditSubject::Event,
            subjectId: $eventId,
            reason: self::TIEBREAKER_ABILITY,
        ));

        throw ForbiddenException::forTiebreaker();
    }

    public function authorizeManagement(ActorData $actor, ?int $roundId): void
    {
        if ($this->canManage($actor)) {
            return;
        }

        $this->deny($actor, $roundId, self::MANAGE_ABILITY);

        throw ForbiddenException::forRounds();
    }

    public function authorizeDeletion(ActorData $actor, int $roundId): void
    {
        if ($this->canDelete($actor)) {
            return;
        }

        $this->deny($actor, $roundId, self::DELETE_ABILITY);

        throw ForbiddenException::forDeletion();
    }

    public function authorizeOfficialVersion(ActorData $actor, int $roundId): void
    {
        if ($this->canSetOfficialVersion($actor)) {
            return;
        }

        $this->deny($actor, $roundId, self::OFFICIAL_VERSION_ABILITY);

        throw ForbiddenException::forOfficialVersion();
    }

    private function deny(ActorData $actor, ?int $roundId, string $ability): void
    {
        $this->audit->execute(new AuditEntryData(
            action: AuditAction::AuthDenied,
            actor: $actor,
            subject: AuditSubject::Round,
            subjectId: $roundId,
            reason: $ability,
        ));
    }
}
