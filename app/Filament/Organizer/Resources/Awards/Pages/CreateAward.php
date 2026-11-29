<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Awards\Pages;

use App\Features\Standings\Actions\SaveAwardAction;
use App\Features\Standings\Models\Award;
use App\Filament\Components\Concerns\HaltsOnProblem;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Forms\AwardFormData;
use App\Filament\Components\Queries\EditionScope;
use App\Filament\Organizer\Resources\Awards\AwardResource;
use App\Shared\Core\Problems\ProblemException;
use Filament\Resources\Pages\CreateRecord;

/**
 * @extends CreateRecord<Award>
 */
final class CreateAward extends CreateRecord
{
    use HaltsOnProblem;

    protected static string $resource = AwardResource::class;

    private SaveAwardAction $saveAward;

    public function boot(SaveAwardAction $saveAward): void
    {
        $this->saveAward = $saveAward;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Award
    {
        try {
            return $this->saveAward->execute(PanelActor::current(), AwardFormData::from(EditionScope::current()->id ?? 0, $data));
        } catch (ProblemException $problemException) {
            $this->haltWith($problemException);
        }
    }
}
