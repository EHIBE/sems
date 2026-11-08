<?php

declare(strict_types=1);

namespace App\Filament\Ssg\Resources\ResultMonitor\Pages;

use App\Filament\Components\Pages\ListResultsBase;
use App\Filament\Ssg\Resources\ResultMonitor\ResultMonitorResource;

final class ListResultMonitor extends ListResultsBase
{
    protected static string $resource = ResultMonitorResource::class;
}
