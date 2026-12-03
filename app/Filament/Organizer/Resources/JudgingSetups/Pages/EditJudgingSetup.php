<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\JudgingSetups\Pages;

use App\Features\Judging\Actions\SaveJudgingSetupAction;
use App\Features\Judging\DTOs\SaveJudgingSetupData;
use App\Features\Judging\Models\Criterion;
use App\Features\Judging\Models\JudgingSetup;
use App\Features\Judging\Support\FixedPoint;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Notification\DetailedActionFeedback;
use App\Filament\Organizer\Resources\JudgingSetups\JudgingSetupResource;
use App\Shared\Core\Problems\ProblemException;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends EditRecord<JudgingSetup>
 */
final class EditJudgingSetup extends EditRecord
{
    protected static string $resource = JudgingSetupResource::class;

    private SaveJudgingSetupAction $saveSetup;

    public function boot(SaveJudgingSetupAction $saveSetup): void
    {
        $this->saveSetup = $saveSetup;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $setup = $this->getRecord();
        $scale = $setup->scale();
        $criteria = [];

        foreach (Criterion::query()->where('judging_setup_id', $setup->id)->orderBy('sequence')->get() as $criterion) {
            $criteria[] = [
                'id' => $criterion->id,
                'name' => $criterion->name,
                'weight' => FixedPoint::toText($criterion->weightHundredths(), FixedPoint::HUNDREDTHS),
            ];
        }

        return [
            'method' => $setup->method->value,
            'scale_min' => $scale === null ? '0' : FixedPoint::toText($scale->minThousandths, FixedPoint::THOUSANDTHS),
            'scale_max' => $scale === null ? null : FixedPoint::toText($scale->maxThousandths, FixedPoint::THOUSANDTHS),
            'scale_step' => $scale === null ? null : FixedPoint::toText($scale->stepThousandths, FixedPoint::THOUSANDTHS),
            'score_out_of_weight' => $setup->score_out_of_weight,
            'criteria' => $criteria,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $setup = $this->getRecord();

        try {
            $this->saveSetup->execute(PanelActor::current(), SaveJudgingSetupData::fromForm($setup->event_id, $data));
        } catch (ProblemException $problemException) {
            DetailedActionFeedback::halt($problemException);
        }

        return $record->refresh();
    }

    protected function getRedirectUrl(): ?string
    {
        return null;
    }
}
