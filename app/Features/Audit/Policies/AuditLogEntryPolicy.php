<?php

declare(strict_types=1);

namespace App\Features\Audit\Policies;

use App\Features\Audit\Models\AuditLogEntry;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\Actor;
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

    public function viewAny(Actor $user): bool
    {
        return $user->toActorData()->hasRole(Role::Tabulator, Role::Admin);
    }

    public function view(Actor $user): bool
    {
        return $this->viewAny($user);
    }

    public function viewScoped(Actor $user, ?AuditLogEntry $entry = null): bool
    {
        if (! $user->toActorData()->hasRole(Role::Organizer)) {
            return false;
        }

        return ! $entry instanceof AuditLogEntry || in_array($entry->subject_type, self::SCOPED_SUBJECTS, true);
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
