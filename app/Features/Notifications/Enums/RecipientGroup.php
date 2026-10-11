<?php

declare(strict_types=1);

namespace App\Features\Notifications\Enums;

use App\Shared\Authorization\Role;

enum RecipientGroup: string
{
    case Ssg = 'ssg';
    case Coa = 'coa';
    case Tvp = 'tvp';
    case Jpg = 'jpg';
    case Volunteer = 'volunteer';
    case AssignedVolunteers = 'assigned_volunteers';
    case Judge = 'judge';
    case AssignedJudges = 'assigned_judges';

    public function staffRole(): ?Role
    {
        return match ($this) {
            self::Ssg => Role::SsgOfficer,
            self::Coa => Role::CoaMember,
            self::Tvp => Role::TvpStaff,
            self::Jpg => Role::JpgAdmin,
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
