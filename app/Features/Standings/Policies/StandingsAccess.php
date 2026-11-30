<?php

declare(strict_types=1);

namespace App\Features\Standings\Policies;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;

final readonly class StandingsAccess
{
    public const string RECOMPUTE_ABILITY = 'standings.recompute';

    public const string DECIDE_TIE_ABILITY = 'standings.decide_tie';

    public const string DELIBERATE_ABILITY = 'standings.deliberate';

    public const string AWARD_ABILITY = 'standings.award';

    public const string MANAGE_AWARDS_ABILITY = 'standings.manage_awards';

    public const string ASSIGN_AWARD_WINNER_ABILITY = 'standings.assign_award_winner';

    public const string REPORT_DEDUCTION_ABILITY = 'standings.report_deduction';

    public const string VIEW_DEDUCTION_REPORTS_ABILITY = 'standings.view_deduction_reports';

    public function data(Actor|ActorData $actor): ActorData
    {
        return $actor instanceof Actor ? $actor->toActorData() : $actor;
    }

    public function canView(ActorData $actor): bool
    {
        return $actor->hasRole(Role::Admin, Role::Organizer, Role::Tabulator, Role::Publication);
    }

    public function canRecompute(ActorData $actor): bool
    {
        return $actor->kind === ActorKind::System || $actor->hasRole(Role::Tabulator);
    }

    public function canDecideTie(ActorData $actor): bool
    {
        return $actor->hasRole(Role::Tabulator);
    }

    public function canDeliberate(ActorData $actor): bool
    {
        return $actor->hasRole(Role::Tabulator);
    }

    public function canAward(ActorData $actor): bool
    {
        return $actor->hasRole(Role::Tabulator);
    }

    public function canManageAwards(ActorData $actor): bool
    {
        return $actor->hasRole(Role::Organizer);
    }

    public function canAssignAwardWinners(ActorData $actor): bool
    {
        return $actor->hasRole(Role::Tabulator);
    }

    public function canReportDeductions(ActorData $actor): bool
    {
        return $actor->hasRole(Role::Organizer);
    }

    public function canViewDeductionReports(ActorData $actor): bool
    {
        return $actor->hasRole(Role::Admin, Role::Organizer, Role::Tabulator);
    }
}
