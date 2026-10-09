<?php

declare(strict_types=1);

namespace App\Features\Accounts\Contracts;

use App\Shared\Authorization\ActorData;

interface ActorLookup
{
    public function find(int $userId): ?ActorData;

    /**
     * @param  array<int, int>  $userIds
     * @return array<int, ActorData>
     */
    public function byIds(array $userIds): array;
}
