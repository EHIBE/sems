<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\JudgingSetups\Pages;

use App\Filament\Organizer\Resources\JudgingSetups\JudgingSetupResource;
use Filament\Resources\Pages\ListRecords;

final class ListJudgingSetups extends ListRecords
{
    protected static string $resource = JudgingSetupResource::class;
}
