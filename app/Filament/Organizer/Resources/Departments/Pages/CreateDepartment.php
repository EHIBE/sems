<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\Departments\Pages;

use App\Features\Directory\Actions\SaveDepartmentAction;
use App\Features\Directory\DTOs\SaveDepartmentData;
use App\Features\Directory\Models\Department;
use App\Filament\Components\Concerns\HaltsOnProblem;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Organizer\Resources\Departments\DepartmentResource;
use App\Shared\Core\Problems\ProblemException;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * @extends CreateRecord<Department>
 */
final class CreateDepartment extends CreateRecord
{
    use HaltsOnProblem;

    protected static string $resource = DepartmentResource::class;

    private SaveDepartmentAction $saveDepartment;

    public function boot(SaveDepartmentAction $saveDepartment): void
    {
        $this->saveDepartment = $saveDepartment;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return Department
     */
    protected function handleRecordCreation(array $data): Model
    {
        try {
            $saved = $this->saveDepartment->execute(PanelActor::current(), SaveDepartmentData::fromForm($data));
        } catch (ProblemException $problemException) {
            $this->haltWith($problemException);
        }

        return Department::query()->findOrFail($saved->id);
    }
}
