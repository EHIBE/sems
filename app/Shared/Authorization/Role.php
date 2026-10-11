<?php

declare(strict_types=1);

namespace App\Shared\Authorization;

enum Role: string
{
    case JpgAdmin = 'jpg_admin';
    case SsgOfficer = 'ssg_officer';
    case CoaMember = 'coa_member';
    case TvpStaff = 'tvp_staff';
    case Volunteer = 'volunteer';

    public function isStaff(): bool
    {
        return $this !== self::Volunteer;
    }

    public function panelId(): ?string
    {
        return match ($this) {
            self::JpgAdmin => 'jpg',
            self::SsgOfficer => 'ssg',
            self::CoaMember => 'coa',
            self::TvpStaff => 'tvp',
            self::Volunteer => null,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::JpgAdmin => 'JPG administrator',
            self::SsgOfficer => 'SSG officer',
            self::CoaMember => 'COA member',
            self::TvpStaff => 'TVP staff',
            self::Volunteer => 'Volunteer',
        };
    }
}
