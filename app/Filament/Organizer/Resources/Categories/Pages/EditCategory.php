<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Categories\Pages;

use App\Features\Directory\Actions\SaveCategoryAction;
use App\Features\Directory\DTOs\SaveCategoryData;
use App\Features\Directory\Models\Category;
use App\Filament\Components\Concerns\HaltsOnProblem;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Organizer\Resources\Categories\CategoryResource;
use App\Shared\Core\Problems\ProblemException;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends EditRecord<Category>
 */
final class EditCategory extends EditRecord
{
    use HaltsOnProblem;

    protected static string $resource = CategoryResource::class;

    private SaveCategoryAction $saveCategory;

    public function boot(SaveCategoryAction $saveCategory): void
    {
        $this->saveCategory = $saveCategory;
    }

    /**
     * @return array<int, DeleteAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            CategoryResource::makeDeleteAction(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            $this->saveCategory->execute(
                PanelActor::current(),
                SaveCategoryData::fromForm($data, $this->getRecord()->id),
            );
        } catch (ProblemException $problemException) {
            $this->haltWith($problemException);
        }

        return $record->refresh();
    }
}
