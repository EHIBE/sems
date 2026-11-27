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
use Filament\Resources\Pages\CreateRecord;

/**
 * @extends CreateRecord<Slide>
 */
final class CreateSlide extends CreateRecord
{
    use HaltsOnProblem;

    protected static string $resource = SlideResource::class;

    private SaveSlideAction $saveSlide;

    public function boot(SaveSlideAction $saveSlide): void
    {
        $this->saveSlide = $saveSlide;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Slide
    {
        try {
            return $this->saveSlide->execute(
                PanelActor::current(),
                SlideData::fromInput($data['image_alt'] ?? null, $data['duration_seconds'] ?? null, FormValues::photoBytes($data['image'] ?? null)),
            );
        } catch (ProblemException $problemException) {
            $this->haltWith($problemException);
        }
    }
}
