<?php

declare(strict_types=1);

namespace App\Filament\Ssg\Resources\JudgingSetups\Pages;

use App\Filament\Ssg\Resources\JudgingSetups\JudgingSetupResource;
use Filament\Resources\Pages\ListRecords;

final class ListJudgingSetups extends ListRecords
{
    protected static string $resource = JudgingSetupResource::class;
}
