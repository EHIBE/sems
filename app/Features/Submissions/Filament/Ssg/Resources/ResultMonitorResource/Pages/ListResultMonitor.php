<?php

declare(strict_types=1);

namespace App\Features\Submissions\Filament\Ssg\Resources\ResultMonitorResource\Pages;

use App\Features\Submissions\Filament\Ssg\Resources\ResultMonitorResource;
use App\Features\Submissions\Filament\Support\ListResultsBase;

final class ListResultMonitor extends ListResultsBase
{
    protected static string $resource = ResultMonitorResource::class;
}
