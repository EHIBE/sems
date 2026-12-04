<?php

declare(strict_types=1);

namespace App\Features\Reporting\Policies;

use App\Features\Reporting\Enums\ReportKind;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;

final readonly class ReportingAccess
{
    public const string EXPORT_ABILITY = 'reports.export';

    public function data(Actor|ActorData $actor): ActorData
    {
        return $actor instanceof Actor ? $actor->toActorData() : $actor;
    }

    public function canExport(ActorData $actor, ReportKind $kind): bool
    {
        return $actor->hasRole(...self::rolesFor($kind));
    }

    /**
     * @return list<Role>
     */
    public static function rolesFor(ReportKind $kind): array
    {
        return match ($kind) {
            ReportKind::AuditLog, ReportKind::Additions => [Role::Tabulator],
            ReportKind::Standings, ReportKind::DayPoints, ReportKind::ResultFeed => [Role::Organizer, Role::Tabulator, Role::Publication],
            ReportKind::ConsolidationBoard,
            ReportKind::ScoreSheet,
            ReportKind::JudgingProgress,
            ReportKind::ResultSheet,
            ReportKind::Events,
            ReportKind::Schedule,
            ReportKind::Rounds,
            ReportKind::Teams,
            ReportKind::Categories,
            ReportKind::Venues => [Role::Organizer, Role::Tabulator],
        };
    }
}
