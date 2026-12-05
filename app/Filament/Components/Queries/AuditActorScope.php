<?php

declare(strict_types=1);

namespace App\Filament\Components\Queries;

use App\Features\Accounts\Models\User;
use App\Features\Audit\Models\AuditLogEntry;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use Illuminate\Database\Eloquent\Builder;

final class AuditActorScope
{
    /**
     * @param  Builder<AuditLogEntry>  $query
     * @param  array<int, Role>  $roles
     * @param  array<int, ActorKind>  $kinds
     * @return Builder<AuditLogEntry>
     */
    public static function apply(Builder $query, array $roles, array $kinds = []): Builder
    {
        return $query->where(static function (Builder $actors) use ($roles, $kinds): void {
            $actors->where(static fn (Builder $users): Builder => $users->where('actor_type', ActorKind::User)
                ->whereIn('actor_id', User::query()->select('id')->whereIn('role', $roles)));

            if ($kinds !== []) {
                $actors->orWhereIn('actor_type', $kinds);
            }
        });
    }

    public static function roleOf(AuditLogEntry $entry): ?Role
    {
        if ($entry->actor_type !== ActorKind::User || $entry->actor_id === null) {
            return null;
        }

        return User::query()->find($entry->actor_id)?->role;
    }
}
