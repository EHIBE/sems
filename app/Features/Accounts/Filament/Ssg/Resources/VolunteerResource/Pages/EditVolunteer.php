<?php

declare(strict_types=1);

namespace App\Features\Accounts\Filament\Ssg\Resources\VolunteerResource\Pages;

use App\Features\Accounts\Actions\UpdateVolunteerAction;
use App\Features\Accounts\DTOs\UpdateVolunteerData;
use App\Features\Accounts\Filament\Ssg\Resources\VolunteerResource;
use App\Features\Accounts\Filament\Support\AccountFeedback;
use App\Features\Accounts\Filament\Support\CurrentActor;
use App\Features\Accounts\Models\User;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * @extends EditRecord<User>
 */
final class EditVolunteer extends EditRecord
{
    protected static string $resource = VolunteerResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $user = $this->getRecord();

        return [
            'name' => $user->name,
            'username' => $user->username,
            'department_id' => $user->department_id,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (! $record instanceof User) {
            throw new LogicException('The volunteer resource edits user records only.');
        }

        $departmentId = $data['department_id'] ?? null;

        try {
            app(UpdateVolunteerAction::class)->execute(CurrentActor::data(), new UpdateVolunteerData(
                $record->id,
                is_string($data['name'] ?? null) ? $data['name'] : '',
                is_string($data['username'] ?? null) ? $data['username'] : '',
                is_numeric($departmentId) ? (int) $departmentId : null,
            ));
        } catch (ValidationException $validationException) {
            throw AccountFeedback::formErrors($validationException);
        }

        return $record->refresh();
    }
}
