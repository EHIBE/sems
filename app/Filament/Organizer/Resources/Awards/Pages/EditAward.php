<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Awards\Pages;

use App\Features\Events\Support\PointsFormat;
use App\Features\Standings\Actions\SaveAwardAction;
use App\Features\Standings\Models\Award;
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
        $data['points'] = PointsFormat::toDecimal($this->getRecord()->points_tenths);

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
