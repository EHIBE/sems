<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Awards\Pages;

use App\Features\Editions\Support\WeightFormat;
use App\Features\Events\Support\PointsFormat;
use App\Features\Standings\Actions\SaveAwardAction;
use App\Features\Standings\Models\Award;
use App\Features\Standings\Models\AwardPlace;
use App\Features\Standings\Models\AwardSegment;
use App\Filament\Components\Concerns\HaltsOnProblem;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Forms\AwardFormData;
use App\Filament\Organizer\Resources\Awards\AwardResource;
use App\Shared\Core\Problems\ProblemException;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends EditRecord<Award>
 */
final class EditAward extends EditRecord
{
    use HaltsOnProblem;

    protected static string $resource = AwardResource::class;

    private SaveAwardAction $saveAward;

    public function boot(SaveAwardAction $saveAward): void
    {
        $this->saveAward = $saveAward;
    }

    /**
     * @return array<int, DeleteAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            AwardResource::makeDeleteAction(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->getRecord();
        $data['points'] = PointsFormat::toDecimal($record->points_tenths);
        $data['places'] = array_values($record->places->map(static fn (AwardPlace $place): array => ['points' => PointsFormat::toDecimal($place->points_tenths)])->all());
        $data['segments'] = array_values($record->segments->map(static fn (AwardSegment $segment): array => ['event_id' => $segment->event_id, 'weight' => WeightFormat::toDecimal($segment->weight_hundredths)])->all());

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Award
    {
        $award = $this->getRecord();

        try {
            return $this->saveAward->execute(PanelActor::current(), AwardFormData::from($award->edition_id, $data), $award->id);
        } catch (ProblemException $problemException) {
            $this->haltWith($problemException);
        }
    }
}
