<?php

declare(strict_types=1);

namespace App\Features\Directory\Filament\Ssg\Resources\DepartmentResource\Pages;

use App\Features\Directory\Actions\SaveDepartmentAction;
use App\Features\Directory\DTOs\SaveDepartmentData;
use App\Features\Directory\Filament\Ssg\Resources\DepartmentResource;
use App\Features\Directory\Filament\Ssg\Support\HaltsOnProblem;
use App\Features\Directory\Filament\Ssg\Support\PanelActor;
use App\Features\Directory\Models\Department;
use App\Shared\Core\Problems\ProblemException;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends EditRecord<Department>
 */
final class EditDepartment extends EditRecord
{
    use HaltsOnProblem;

    protected static string $resource = DepartmentResource::class;

    private SaveDepartmentAction $saveDepartment;

    public function boot(SaveDepartmentAction $saveDepartment): void
    {
        $this->saveDepartment = $saveDepartment;
    }

    /**
     * @return array<int, DeleteAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            DepartmentResource::makeDeleteAction(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            $this->saveDepartment->execute(
                PanelActor::current(),
                SaveDepartmentData::fromForm($data, $this->getRecord()->id),
            );
        } catch (ProblemException $problemException) {
            $this->haltWith($problemException);
        }

        return $record->refresh();
    }
}
