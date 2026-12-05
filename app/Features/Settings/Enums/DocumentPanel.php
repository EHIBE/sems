<?php

declare(strict_types=1);

namespace App\Features\Settings\Enums;

use App\Shared\Authorization\Role;

enum DocumentPanel: string
{
    case Admin = 'admin';
    case Organizer = 'organizer';
    case Tabulator = 'tabulator';
    case Publication = 'publication';

    public static function forRole(?Role $role): ?self
    {
        return self::tryFrom($role?->panelId() ?? '');
    }

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin panel',
            self::Organizer => 'Organizer panel',
            self::Tabulator => 'Tabulator panel',
            self::Publication => 'Publication panel',
        };
    }
}
