<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Slides\Pages;

use App\Features\PublicRanking\Actions\SaveSlideAction;
use App\Features\PublicRanking\DTOs\SlideData;
use App\Features\PublicRanking\Models\Slide;
use App\Filament\Components\Concerns\HaltsOnProblem;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Forms\FormValues;
use App\Filament\Organizer\Resources\Slides\SlideResource;
use App\Shared\Core\Problems\ProblemException;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends EditRecord<Slide>
 */
final class EditSlide extends EditRecord
{
    use HaltsOnProblem;

    protected static string $resource = SlideResource::class;

    private SaveSlideAction $saveSlide;

    public function boot(SaveSlideAction $saveSlide): void
    {
        $this->saveSlide = $saveSlide;
    }

    /**
     * @return array<int, DeleteAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            SlideResource::makeDeleteAction(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Slide
    {
        try {
            return $this->saveSlide->execute(
                PanelActor::current(),
                SlideData::fromInput($data['image_alt'] ?? null, $data['duration_seconds'] ?? null, FormValues::photoBytes($data['image'] ?? null)),
                $this->getRecord()->id,
            );
        } catch (ProblemException $problemException) {
            $this->haltWith($problemException);
        }
    }
}
