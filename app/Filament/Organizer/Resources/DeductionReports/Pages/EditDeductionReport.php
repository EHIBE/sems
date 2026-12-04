<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\DeductionReports\Pages;

use App\Features\Editions\Support\WeightFormat;
use App\Features\Events\Support\PointsFormat;
use App\Features\Standings\Actions\UpdateDeductionReportAction;
use App\Features\Standings\Enums\DeductionTarget;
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
        $record = $this->getRecord();
        $data['direction'] = $record->direction->value;
        $data['kind'] = $record->kind->value;
        $data['target'] = DeductionTarget::of($record->category_id)->value;
        $data['points'] = $record->points_tenths === null ? null : PointsFormat::toDecimal($record->points_tenths);
        $data['percent'] = $record->percent_hundredths === null ? null : WeightFormat::toDecimal($record->percent_hundredths);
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
