<?php

declare(strict_types=1);

namespace App\Filament\Components\Panel;

enum StaffPanel: string
{
    case Jpg = 'jpg';
    case Ssg = 'ssg';
    case Coa = 'coa';
    case Tvp = 'tvp';

    public function label(): string
    {
        return strtoupper($this->value);
    }

    public function organisation(): string
    {
        return match ($this) {
            self::Jpg => 'Junior Programmers Group',
            self::Ssg => 'Supreme Student Government',
            self::Coa => 'Commission on Audit',
            self::Tvp => 'The Voice Publication',
        };
    }

    public function purpose(): string
    {
        return match ($this) {
            self::Jpg => 'Accounts, settings and system health.',
            self::Ssg => 'Events, points, schedules and volunteers.',
            self::Coa => 'Verify, correct and lock results.',
            self::Tvp => 'Verified results and release times.',
        };
    }

    public function logoPath(): string
    {
        return 'images/brand/'.$this->value.'.png';
    }

    public function accent(): PanelAccent
    {
        return match ($this) {
            self::Jpg => new PanelAccent('#6E0201', '#6E0201', '#EC7A7A', '#EC7A7A'),
            self::Ssg => new PanelAccent('#FFC000', '#8A5A0B', '#F3F1EA', '#FFC000'),
            self::Coa => new PanelAccent('#243E64', '#243E64', '#7FA6DB', '#7FA6DB'),
            self::Tvp => new PanelAccent('#63041C', '#63041C', '#EA8299', '#EA8299'),
        };
    }
}
