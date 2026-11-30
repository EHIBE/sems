<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\DeductionReports\Pages;

use App\Features\Standings\Actions\FileDeductionReportAction;
use App\Features\Standings\Models\DeductionReport;
use App\Filament\Components\Concerns\HaltsOnProblem;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Forms\DeductionReportFormData;
use App\Filament\Components\Queries\EditionScope;
use App\Filament\Organizer\Resources\DeductionReports\DeductionReportResource;
use App\Shared\Core\Problems\ProblemException;
use Filament\Resources\Pages\CreateRecord;

/**
 * @extends CreateRecord<DeductionReport>
 */
final class CreateDeductionReport extends CreateRecord
{
    use HaltsOnProblem;

    protected static string $resource = DeductionReportResource::class;

    protected static bool $canCreateAnother = false;

    private FileDeductionReportAction $fileReport;

    public function boot(FileDeductionReportAction $fileReport): void
    {
        $this->fileReport = $fileReport;
    }

    public function getSubheading(): string
    {
        return 'COA receives a Telegram alert and reviews the report. It deducts nothing until COA approves it.';
    }

    protected function getCreatedNotificationTitle(): string
    {
        return 'Deduction report filed';
    }

    protected function getRedirectUrl(): string
    {
        return DeductionReportResource::getUrl('view', ['record' => $this->getRecord()]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): DeductionReport
    {
        try {
            return $this->fileReport->execute(PanelActor::current(), DeductionReportFormData::from(EditionScope::current()->id ?? 0, $data));
        } catch (ProblemException $problemException) {
            $this->haltWith($problemException);
        }
    }
}
