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
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends CreateRecord<Category>
 */
final class CreateCategory extends CreateRecord
{
    use HaltsOnProblem;

    protected static string $resource = CategoryResource::class;

    private SaveCategoryAction $saveCategory;

    public function boot(SaveCategoryAction $saveCategory): void
    {
        $this->saveCategory = $saveCategory;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return Category
     */
    protected function handleRecordCreation(array $data): Model
    {
        try {
            $saved = $this->saveCategory->execute(PanelActor::current(), SaveCategoryData::fromForm($data));
        } catch (ProblemException $problemException) {
            $this->haltWith($problemException);
        }

        return Category::query()->findOrFail($saved->id);
    }
}
