<?php

declare(strict_types=1);

namespace App\Features\Accounts\Api\Requests;

use App\Features\Accounts\DTOs\ChangePasswordData;
use App\Features\Accounts\Models\User;

final class ChangePasswordRequest extends AuthenticatedRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can('changePassword', $user);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    public function toData(): ChangePasswordData
    {
        $tokenId = $this->accessToken()->getKey();

        return new ChangePasswordData(
            $this->string('current_password')->toString(),
            $this->string('password')->toString(),
            is_int($tokenId) ? $tokenId : null,
        );
    }
}
