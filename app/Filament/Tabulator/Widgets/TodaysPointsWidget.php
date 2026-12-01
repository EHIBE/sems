<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Widgets;

use App\Filament\Components\Widgets\TodaysPointsWidgetBase;
use App\Filament\Tabulator\Pages\DayPointsPage;

final class TodaysPointsWidget extends TodaysPointsWidgetBase
{
    protected static ?int $sort = 6;

    protected static function dayPointsPage(): string
    {
        return DayPointsPage::class;
    }
}
