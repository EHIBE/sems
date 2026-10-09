<?php

declare(strict_types=1);

namespace App\Features\Accounts\Filament\Jpg\Resources\UserResource\Pages;

use App\Features\Accounts\Actions\UpdateStaffUserAction;
use App\Features\Accounts\DTOs\UpdateStaffUserData;
use App\Features\Accounts\Exceptions\ForbiddenAccountOperationException;
use App\Features\Accounts\Filament\Jpg\Resources\UserResource;
use App\Features\Accounts\Filament\Support\AccountFeedback;
use App\Features\Accounts\Filament\Support\CurrentActor;
use App\Features\Accounts\Models\User;
use App\Shared\Authorization\Role;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * @extends EditRecord<User>
 */
final class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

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
            'email' => $user->email,
            'role' => $user->role->value,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $role = Role::tryFrom(is_string($data['role'] ?? null) ? $data['role'] : '');

        if (! $record instanceof User || $role === null) {
            throw ValidationException::withMessages(['data.role' => ['Choose a staff role.']]);
        }

        try {
            app(UpdateStaffUserAction::class)->execute(CurrentActor::data(), new UpdateStaffUserData(
                $record->id,
                is_string($data['name'] ?? null) ? $data['name'] : '',
                is_string($data['email'] ?? null) ? $data['email'] : '',
                $role,
            ));
        } catch (ValidationException $exception) {
            throw AccountFeedback::formErrors($exception);
        } catch (ForbiddenAccountOperationException $exception) {
            throw ValidationException::withMessages(['data.role' => [$exception->getMessage()]]);
        }

        return $record->refresh();
    }
}
