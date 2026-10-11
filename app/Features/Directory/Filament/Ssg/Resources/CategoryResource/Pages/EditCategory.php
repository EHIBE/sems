<?php

declare(strict_types=1);

namespace App\Features\Directory\Filament\Ssg\Resources\CategoryResource\Pages;

use App\Features\Directory\Actions\SaveCategoryAction;
use App\Features\Directory\DTOs\SaveCategoryData;
use App\Features\Directory\Filament\Ssg\Resources\CategoryResource;
use App\Features\Directory\Filament\Ssg\Support\HaltsOnProblem;
use App\Features\Directory\Filament\Ssg\Support\PanelActor;
use App\Features\Directory\Models\Category;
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
