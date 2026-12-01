<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\DeductionReports\Pages;

use App\Features\Events\Support\PointsFormat;
use App\Features\Standings\Actions\UpdateDeductionReportAction;
use App\Features\Standings\Models\DeductionReport;
use App\Filament\Components\Actions\DeductionReportActions;
use App\Filament\Components\Concerns\HaltsOnProblem;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Forms\DeductionReportFormData;
use App\Filament\Organizer\Resources\DeductionReports\DeductionReportResource;
use App\Shared\Core\Problems\ProblemException;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends EditRecord<DeductionReport>
 */
final class EditDeductionReport extends EditRecord
{
    use HaltsOnProblem;

    protected static string $resource = DeductionReportResource::class;

    private UpdateDeductionReportAction $updateReport;

    public function boot(UpdateDeductionReportAction $updateReport): void
    {
        $this->updateReport = $updateReport;
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            DeductionReportActions::withdraw()->successRedirectUrl(DeductionReportResource::getUrl('index')),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return DeductionReportResource::getUrl('view', ['record' => $this->getRecord()]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['points'] = PointsFormat::toDecimal($this->getRecord()->points_tenths);
        $data['photos'] = [];

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): DeductionReport
    {
        $report = $this->getRecord();

        try {
            return $this->updateReport->execute(PanelActor::current(), $report->id, DeductionReportFormData::from($report->edition_id, $data));
        } catch (ProblemException $problemException) {
            $this->haltWith($problemException);
        }
    }
}
