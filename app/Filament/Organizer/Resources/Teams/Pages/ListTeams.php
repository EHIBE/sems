<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Teams\Pages;

use App\Features\Reporting\Enums\ReportKind;
use App\Filament\Components\Actions\ExportTableAction;
use App\Filament\Organizer\Resources\Teams\TeamResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListTeams extends ListRecords
{
    protected static string $resource = TeamResource::class;

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            ExportTableAction::make()->report(ReportKind::Teams),
        ];
    }
}
