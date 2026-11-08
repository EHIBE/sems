<?php

declare(strict_types=1);

namespace App\Filament\Components\Panel;

enum StaffPanel: string
{
    case Admin = 'admin';
    case Organizer = 'organizer';
    case Tabulator = 'tabulator';
    case Publication = 'publication';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'JPG',
            self::Organizer => 'SSG',
            self::Tabulator => 'COA',
            self::Publication => 'TVP',
        };
    }

    public function organisation(): string
    {
        return match ($this) {
            self::Admin => 'Junior Programmers Group',
            self::Organizer => 'Supreme Student Government',
            self::Tabulator => 'Commission on Audit',
            self::Publication => 'The Voice Publication',
        };
    }

    public function purpose(): string
    {
        return match ($this) {
            self::Admin => 'Accounts, settings and system health.',
            self::Organizer => 'Events, points, schedules and volunteers.',
            self::Tabulator => 'Verify, correct and lock results.',
            self::Publication => 'Verified results and release times.',
        };
    }

    public function logoPath(): string
    {
        return 'images/brand/'.strtolower($this->label()).'.png';
    }

    public function accent(): PanelAccent
    {
        return match ($this) {
            self::Admin => new PanelAccent('#6E0201', '#6E0201', '#EC7A7A', '#EC7A7A'),
            self::Organizer => new PanelAccent('#FFC000', '#8A5A0B', '#F3F1EA', '#FFC000'),
            self::Tabulator => new PanelAccent('#243E64', '#243E64', '#7FA6DB', '#7FA6DB'),
            self::Publication => new PanelAccent('#63041C', '#63041C', '#EA8299', '#EA8299'),
        };
    }
}
