<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\JudgingSetups\Pages;

use App\Filament\Organizer\Resources\JudgingSetups\JudgingSetupResource;
use App\Filament\Organizer\Resources\JudgingSetups\Widgets\JudgingSetupReadinessWidget;
use Filament\Resources\Pages\ListRecords;
use Filament\Widgets\Widget;

final class ListJudgingSetups extends ListRecords
{
    protected static string $resource = JudgingSetupResource::class;

    /**
     * @return array<class-string<Widget>>
     */
    protected function getHeaderWidgets(): array
    {
        return [JudgingSetupReadinessWidget::class];
    }
}
