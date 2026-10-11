<?php

declare(strict_types=1);

namespace App\Features\Judging\Filament\Ssg\Resources\JudgingSetupResource\Pages;

use App\Features\Judging\Filament\Ssg\Resources\JudgingSetupResource;
use Filament\Resources\Pages\ListRecords;

final class ListJudgingSetups extends ListRecords
{
    protected static string $resource = JudgingSetupResource::class;
}
