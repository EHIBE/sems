<?php

declare(strict_types=1);

namespace App\Filament\Components\Panel;

use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum PanelNavigationGroup: string implements HasIcon, HasLabel
{
    case Verification = 'Verification';
    case Results = 'Results';
    case Events = 'Events';
    case Judging = 'Judging';
    case Directory = 'Directory';
    case Edition = 'Edition';
    case Accounts = 'Accounts';
    case System = 'System';

    public function getLabel(): string
    {
        return $this->value;
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Verification => Heroicon::OutlinedClipboardDocumentCheck,
            self::Results => Heroicon::OutlinedTrophy,
            self::Events => Heroicon::OutlinedCalendarDays,
            self::Judging => Heroicon::OutlinedStar,
            self::Directory => Heroicon::OutlinedBuildingOffice2,
            self::Edition => Heroicon::OutlinedFlag,
            self::Accounts => Heroicon::OutlinedUserGroup,
            self::System => Heroicon::OutlinedCog6Tooth,
        };
    }
}
