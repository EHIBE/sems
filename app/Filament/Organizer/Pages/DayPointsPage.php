<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Pages;

use App\Filament\Components\Pages\DayPointsPageBase;

final class DayPointsPage extends DayPointsPageBase
{
    protected function showsProjected(): bool
    {
        return false;
    }
}
