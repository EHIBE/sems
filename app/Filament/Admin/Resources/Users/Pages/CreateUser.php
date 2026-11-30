<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\Users\Pages;

use App\Features\Accounts\Actions\CreateStaffUserAction;
use App\Features\Accounts\DTOs\NewStaffUserData;
use App\Features\Accounts\Models\User;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Filament\Components\Concerns\CurrentActor;
use App\Filament\Components\Infolists\CredentialModal;
use App\Filament\Components\Notification\AccountFeedback;
use App\Shared\Authorization\Role;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

/**
 * @extends CreateRecord<User>
 */
final class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected static bool $canCreateAnother = false;

    protected function getCreatedNotificationTitle(): ?string
    {
        return null;
    }

    protected function getRedirectUrl(): string
    {
        return UserResource::getUrl('index', ['tableAction' => CredentialModal::SHOW, 'tableActionRecord' => $this->record?->getKey()]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): User
    {
        $role = Role::tryFrom(is_string($data['role'] ?? null) ? $data['role'] : '');

        if ($role === null) {
            throw ValidationException::withMessages(['data.role' => ['Choose a staff role.']]);
        }

        try {
            $created = app(CreateStaffUserAction::class)->execute(CurrentActor::data(), new NewStaffUserData(
                is_string($data['name'] ?? null) ? $data['name'] : '',
                is_string($data['username'] ?? null) ? $data['username'] : '',
                is_string($data['email'] ?? null) ? $data['email'] : '',
                $role,
            ));
        } catch (ValidationException $validationException) {
            throw AccountFeedback::formErrors($validationException);
        }

        AccountFeedback::passwordIssued('Staff account created', $created);

        return User::query()->findOrFail($created->userId);
    }
}
