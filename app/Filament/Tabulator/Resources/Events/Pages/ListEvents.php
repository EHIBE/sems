<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Resources\Events\Pages;

use App\Features\Reporting\Enums\ReportKind;
use App\Filament\Components\Actions\ExportTableAction;
use App\Filament\Tabulator\Resources\Events\EventReadOnlyResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

final class ListEvents extends ListRecords
{
    protected static string $resource = EventReadOnlyResource::class;

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [ExportTableAction::make()->report(ReportKind::Events)];
    }
}
