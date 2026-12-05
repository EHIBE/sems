<?php

declare(strict_types=1);

namespace App\Features\Accounts\Contracts;

interface RecipientEmails
{
    /**
     * @param  list<int>  $userIds
     * @return array<int, string> The address of each active user that has one, keyed by user id
     */
    public function forUsers(array $userIds): array;
}
