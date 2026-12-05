<?php

declare(strict_types=1);

namespace App\Features\Accounts\Models\Queries;

use App\Features\Accounts\Contracts\RecipientEmails;
use App\Features\Accounts\Models\User;

final class EloquentRecipientEmails implements RecipientEmails
{
    /**
     * @param  list<int>  $userIds
     * @return array<int, string>
     */
    public function forUsers(array $userIds): array
    {
        if ($userIds === []) {
            return [];
        }

        $emails = [];

        foreach (User::query()->whereIn('id', $userIds)->where('active', true)->whereNotNull('email')->orderBy('id')->get(['id', 'email']) as $user) {
            if ($user->email !== null && $user->email !== '') {
                $emails[$user->id] = $user->email;
            }
        }

        return $emails;
    }
}
