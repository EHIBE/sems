<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use BackedEnum;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\Support\Icons\Heroicon;

final class PanelDashboard extends Dashboard
{
    public const string OFF_HOME_PATH = '/dashboard';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    public static function getRoutePath(Panel $panel): string
    {
        return PanelLanding::tryFrom($panel->getId()) instanceof PanelLanding ? self::OFF_HOME_PATH : parent::getRoutePath($panel);
    }

    /**
     * @return array<string, int>
     */
    public function getColumns(): array
    {
        return ['default' => 1, 'md' => 2, 'xl' => 3];
    }
}
