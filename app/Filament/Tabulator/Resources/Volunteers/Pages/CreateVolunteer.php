<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Resources\Volunteers\Pages;

use App\Features\Accounts\Actions\CreateVolunteerAction;
use App\Features\Accounts\DTOs\NewVolunteerData;
use App\Features\Accounts\Models\User;
use App\Filament\Components\Concerns\CurrentActor;
use App\Filament\Components\Infolists\CredentialModal;
use App\Filament\Components\Notification\AccountFeedback;
use App\Filament\Tabulator\Resources\Volunteers\VolunteerResource;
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

    protected function getRedirectUrl(): string
    {
        return VolunteerResource::getUrl('index', ['tableAction' => CredentialModal::SHOW, 'tableActionRecord' => $this->record?->getKey()]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): User
    {
        try {
            $created = app(CreateVolunteerAction::class)->execute(CurrentActor::data(), new NewVolunteerData(
                is_string($data['name'] ?? null) ? $data['name'] : '',
                is_string($data['username'] ?? null) ? $data['username'] : '',
            ));
        } catch (ValidationException $validationException) {
            throw AccountFeedback::formErrors($validationException);
        }

        AccountFeedback::passwordIssued('Volunteer account created', $created);

        return User::query()->findOrFail($created->userId);
    }
}
