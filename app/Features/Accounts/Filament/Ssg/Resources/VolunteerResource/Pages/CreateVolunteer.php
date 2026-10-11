<?php

declare(strict_types=1);

namespace App\Features\Accounts\Filament\Ssg\Resources\VolunteerResource\Pages;

use App\Features\Accounts\Actions\CreateVolunteerAction;
use App\Features\Accounts\DTOs\NewVolunteerData;
use App\Features\Accounts\Filament\Ssg\Resources\VolunteerResource;
use App\Features\Accounts\Filament\Support\AccountFeedback;
use App\Features\Accounts\Filament\Support\CurrentActor;
use App\Features\Accounts\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

/**
 * @extends CreateRecord<User>
 */
final class CreateVolunteer extends CreateRecord
{
    protected static string $resource = VolunteerResource::class;

    protected static bool $canCreateAnother = false;

    protected function getCreatedNotificationTitle(): ?string
    {
        return null;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): User
    {
        $departmentId = $data['department_id'] ?? null;

        try {
            $created = app(CreateVolunteerAction::class)->execute(CurrentActor::data(), new NewVolunteerData(
                is_string($data['name'] ?? null) ? $data['name'] : '',
                is_string($data['username'] ?? null) ? $data['username'] : '',
                is_numeric($departmentId) ? (int) $departmentId : null,
            ));
        } catch (ValidationException $validationException) {
            throw AccountFeedback::formErrors($validationException);
        }

        AccountFeedback::passwordIssued('Volunteer account created', $created);

        return User::query()->findOrFail($created->userId);
    }
}
