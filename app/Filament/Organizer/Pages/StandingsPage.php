<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Pages;

use App\Filament\Components\Pages\StandingsPageBase;

final class StandingsPage extends StandingsPageBase
{
    protected function showsProjected(): bool
    {
        return false;
    }
}
