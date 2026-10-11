<?php

declare(strict_types=1);

namespace App\Features\Accounts\Models\Queries;

use App\Features\Accounts\Contracts\ActorLookup;
use App\Features\Accounts\Models\User;
use App\Shared\Authorization\ActorData;

final class EloquentActorLookup implements ActorLookup
{
    private const array COLUMNS = ['id', 'name', 'role'];

    public function find(int $userId): ?ActorData
    {
        $user = User::withTrashed()->find($userId, self::COLUMNS);

        return $user?->toActorData();
    }

    /**
     * @param  array<int, int>  $userIds
     * @return array<int, ActorData>
     */
    public function byIds(array $userIds): array
    {
        if ($userIds === []) {
            return [];
        }

        return User::withTrashed()
            ->whereIn('id', $userIds)
            ->get(self::COLUMNS)
            ->mapWithKeys(static fn (User $user): array => [$user->id => $user->toActorData()])
            ->all();
    }
}
