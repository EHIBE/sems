<?php

declare(strict_types=1);

namespace App\Features\Accounts\Api\Requests;

use App\Features\Accounts\DTOs\LoginVolunteerData;
use Illuminate\Foundation\Http\FormRequest;

final class LoginVolunteerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    public function toData(): LoginVolunteerData
    {
        return new LoginVolunteerData(
            $this->string('username')->toString(),
            $this->string('password')->toString(),
        );
    }
}
