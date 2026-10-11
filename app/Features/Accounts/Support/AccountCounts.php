<?php

declare(strict_types=1);

namespace App\Features\Accounts\Support;

use App\Features\Accounts\Models\User;
use App\Shared\Authorization\Role;

final class AccountCounts
{
    /**
     * @return array<string, int>
     */
    public static function byRole(): array
    {
        $counts = [];

        foreach (Role::cases() as $role) {
            $counts[$role->value] = 0;
        }

        $rows = User::query()
            ->toBase()
            ->select('role')
            ->selectRaw('count(*) as account_total')
            ->groupBy('role')
            ->get();

        foreach ($rows as $row) {
            $role = is_string($row->role) ? Role::tryFrom($row->role) : null;
            $total = is_numeric($row->account_total) ? (int) $row->account_total : 0;

            if ($role instanceof Role) {
                $counts[$role->value] = $total;
            }
        }

        return $counts;
    }

    public static function inactive(): int
    {
        return User::query()->where('active', false)->count();
    }
}
