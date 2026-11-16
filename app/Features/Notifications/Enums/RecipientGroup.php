<?php

declare(strict_types=1);

namespace App\Features\Notifications\Enums;

use App\Shared\Authorization\Role;

enum RecipientGroup: string
{
    case Organizer = 'organizer';
    case Tabulator = 'tabulator';
    case Publication = 'publication';
    case Admin = 'admin';
    case Volunteer = 'volunteer';
    case AssignedVolunteers = 'assigned_volunteers';
    case Judge = 'judge';
    case AssignedJudges = 'assigned_judges';

    public function staffRole(): ?Role
    {
        return match ($this) {
            self::Organizer => Role::Organizer,
            self::Tabulator => Role::Tabulator,
            self::Publication => Role::Publication,
            self::Admin => Role::Admin,
            self::Volunteer, self::AssignedVolunteers, self::Judge, self::AssignedJudges => null,
        };
    }

    public function isStaff(): bool
    {
        return $this->staffRole() instanceof Role;
    }

    public function isJudge(): bool
    {
        return $this === self::Judge || $this === self::AssignedJudges;
    }
}
