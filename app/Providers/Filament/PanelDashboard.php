<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use BackedEnum;
use Filament\Facades\Filament;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

final class PanelDashboard extends Dashboard
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    /**
     * @return array<string, int>
     */
    public function getColumns(): array
    {
        return ['default' => 1, 'md' => 2, 'xl' => 3];
    }

    public function getSubheading(): string|Htmlable|null
    {
        $panel = Filament::getCurrentPanel();

        return $panel instanceof Panel ? $panel->getBrandName() : null;
    }
}
