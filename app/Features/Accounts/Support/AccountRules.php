<?php

declare(strict_types=1);

namespace App\Features\Accounts\Support;

use Illuminate\Validation\Rule;

final class AccountRules
{
    public static function normalizeUsername(string $username): string
    {
        return mb_strtolower(trim($username));
    }

    public static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    /**
     * @return array<int, mixed>
     */
    public static function name(): array
    {
        return ['required', 'string', 'max:255'];
    }

    /**
     * @return array<int, mixed>
     */
    public static function username(?int $ignoreUserId = null): array
    {
        return [
            'required',
            'string',
            'min:3',
            'max:64',
            'regex:/^[a-z0-9._-]+$/',
            Rule::unique('users', 'username')->ignore($ignoreUserId),
        ];
    }

    /**
     * @return array<int, mixed>
     */
    public static function requiredEmail(?int $ignoreUserId = null): array
    {
        return ['required', 'string', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($ignoreUserId)];
    }

    /**
     * @return array<int, mixed>
     */
    public static function optionalEmail(?int $ignoreUserId = null): array
    {
        return ['nullable', 'string', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($ignoreUserId)];
    }
}
