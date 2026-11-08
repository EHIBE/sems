<?php

declare(strict_types=1);

namespace App\Shared\Authorization;

enum Role: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case Organizer = 'organizer';
    case Tabulator = 'tabulator';
    case Publication = 'publication';
    case Volunteer = 'volunteer';

    private const array LEGACY_VALUES = [
        'jpg_admin' => 'admin',
        'ssg_officer' => 'organizer',
        'coa_member' => 'tabulator',
        'tvp_staff' => 'publication',
    ];

    public static function fromStored(string $value): ?self
    {
        return self::tryFrom(self::LEGACY_VALUES[$value] ?? $value);
    }

    public function isStaff(): bool
    {
        return $this !== self::Volunteer;
    }

    public function panelId(): ?string
    {
        return match ($this) {
            self::SuperAdmin, self::Admin => 'admin',
            self::Organizer => 'organizer',
            self::Tabulator => 'tabulator',
            self::Publication => 'publication',
            self::Volunteer => null,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super administrator',
            self::Admin => 'Administrator',
            self::Organizer => 'Organizer',
            self::Tabulator => 'Tabulator',
            self::Publication => 'Publication staff',
            self::Volunteer => 'Volunteer',
        };
    }
}
