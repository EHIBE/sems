<?php

declare(strict_types=1);

namespace App\Filament\Publication\Resources\PublicationStaff\Pages;

use App\Features\Coverage\Actions\SaveStaffAction;
use App\Features\Coverage\DTOs\SaveStaffData;
use App\Features\Coverage\Models\PublicationStaff;
use App\Filament\Components\Concerns\HaltsOnProblem;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Publication\Resources\PublicationStaff\PublicationStaffResource;
use App\Shared\Core\Problems\ProblemException;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Database\Eloquent\Model;

final class ManagePublicationStaff extends ManageRecords
{
    use HaltsOnProblem;

    protected static string $resource = PublicationStaffResource::class;

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('New staff member')
                ->using(function (array $data, SaveStaffAction $save): Model {
                    /** @var array<string, mixed> $data */
                    try {
                        $saved = $save->execute(PanelActor::current(), SaveStaffData::fromForm($data));
                    } catch (ProblemException $problemException) {
                        $this->haltWith($problemException);
                    }

                    return PublicationStaff::query()->findOrFail($saved->id);
                }),
        ];
    }
}
