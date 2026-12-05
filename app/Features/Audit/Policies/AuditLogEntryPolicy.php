<?php

declare(strict_types=1);

namespace App\Features\Audit\Policies;

use App\Features\Audit\Models\AuditLogEntry;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;

final class AuditLogEntryPolicy
{
    /**
     * The edition records whose audit rows the organizer reads. Accounts, sign-ins, settings and anything added later stay hidden.
     */
    public const array SCOPED_SUBJECTS = [
        AuditSubject::Event,
        AuditSubject::Round,
        AuditSubject::EventSession,
        AuditSubject::ResultVersion,
        AuditSubject::ResultEntry,
        AuditSubject::DeductionReport,
        AuditSubject::JudgingSetup,
        AuditSubject::Slide,
        AuditSubject::StandingsCurtain,
        AuditSubject::CurtainSchedule,
        AuditSubject::Standing,
        AuditSubject::Team,
        AuditSubject::Category,
        AuditSubject::Venue,
    ];

    /**
     * The scoped subjects shared by every edition, whose audit rows carry no edition.
     */
    public const array SHARED_SUBJECTS = [
        AuditSubject::Slide,
        AuditSubject::Team,
        AuditSubject::Category,
        AuditSubject::Venue,
    ];

    /**
     * The result subjects whose rows the organizer reads only for these actions (D216).
     */
    public const array RESULT_SUBJECTS = [
        AuditSubject::ResultVersion,
        AuditSubject::ResultEntry,
    ];

    /**
     * The result actions the organizer reads: approval and what follows it.
     */
    public const array OFFICIAL_RESULT_ACTIONS = [
        AuditAction::ResultApproved,
        AuditAction::ResultCorrected,
        AuditAction::ResultLocked,
        AuditAction::ResultReopenApproved,
        AuditAction::ResultPublished,
        AuditAction::ResultReleaseScheduled,
    ];

    public const array ORGANIZER_ACTOR_ROLES = [Role::Organizer];

    public const array TABULATOR_ACTOR_ROLES = [Role::Tabulator, Role::Volunteer];

    public const array TABULATOR_ACTOR_KINDS = [ActorKind::Judge];

    public function viewAny(Actor $user): bool
    {
        return $user->toActorData()->hasRole(Role::Tabulator, Role::Admin);
    }

    public function view(Actor $user, ?AuditLogEntry $entry = null, ?Role $actorRole = null): bool
    {
        $actor = $user->toActorData();

        if ($actor->hasRole(Role::Admin)) {
            return true;
        }

        if (! $actor->hasRole(Role::Tabulator)) {
            return false;
        }

        return ! $entry instanceof AuditLogEntry
            || in_array($entry->actor_type, self::TABULATOR_ACTOR_KINDS, true)
            || ($entry->actor_type === ActorKind::User && in_array($actorRole, self::TABULATOR_ACTOR_ROLES, true));
    }

    public function viewScoped(Actor $user, ?AuditLogEntry $entry = null, ?Role $actorRole = null): bool
    {
        if (! $user->toActorData()->hasRole(Role::Organizer)) {
            return false;
        }

        if (! $entry instanceof AuditLogEntry) {
            return true;
        }

        if ($entry->actor_type !== ActorKind::User || ! in_array($actorRole, self::ORGANIZER_ACTOR_ROLES, true)) {
            return false;
        }

        if (in_array($entry->subject_type, self::RESULT_SUBJECTS, true)) {
            return in_array($entry->action, self::OFFICIAL_RESULT_ACTIONS, true);
        }

        return in_array($entry->subject_type, self::SCOPED_SUBJECTS, true);
    }

    public function create(): bool
    {
        return false;
    }

    public function update(): bool
    {
        return false;
    }

    public function delete(): bool
    {
        return false;
    }

    public function deleteAny(): bool
    {
        return false;
    }

    public function restore(): bool
    {
        return false;
    }

    public function restoreAny(): bool
    {
        return false;
    }

    public function forceDelete(): bool
    {
        return false;
    }

    public function forceDeleteAny(): bool
    {
        return false;
    }

    public function replicate(): bool
    {
        return false;
    }

    public function reorder(): bool
    {
        return false;
    }
}
