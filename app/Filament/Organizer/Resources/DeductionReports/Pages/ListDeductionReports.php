<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\DeductionReports\Pages;

use App\Filament\Organizer\Resources\DeductionReports\DeductionReportResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

final class ListDeductionReports extends ListRecords
{
    protected static string $resource = DeductionReportResource::class;

    public function getSubheading(): string
    {
        return 'Guideline infractions SSG caught, with the article, a note and photos. COA approves or rejects each one. Only approved reports are deducted, in the final deliberation.';
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('File a deduction report')->icon(Heroicon::OutlinedPlus),
        ];
    }
}
