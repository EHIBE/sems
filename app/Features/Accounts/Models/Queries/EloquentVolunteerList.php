<?php

declare(strict_types=1);

namespace App\Features\Accounts\Models\Queries;

use App\Features\Accounts\Contracts\VolunteerList;
use App\Features\Accounts\DTOs\VolunteerData;
use App\Features\Accounts\Models\User;
use App\Shared\Authorization\Role;
use Illuminate\Database\Eloquent\Builder;

final class EloquentVolunteerList implements VolunteerList
{
    private const array COLUMNS = ['id', 'name', 'username', 'department_id', 'active'];

    /**
     * @return array<int, VolunteerData>
     */
    public function active(): array
    {
        return $this->volunteers()
            ->where('active', true)
            ->orderBy('name')
            ->orderBy('id')
            ->get(self::COLUMNS)
            ->map($this->toData(...))
            ->values()
            ->all();
    }

    public function find(int $id): ?VolunteerData
    {
        $volunteer = $this->volunteers()->find($id, self::COLUMNS);

        return $volunteer === null ? null : $this->toData($volunteer);
    }

    /**
     * @param  array<int, int>  $ids
     * @return array<int, VolunteerData>
     */
    public function byIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return $this->volunteers()
            ->whereIn('id', $ids)
            ->get(self::COLUMNS)
            ->mapWithKeys(fn (User $volunteer): array => [$volunteer->id => $this->toData($volunteer)])
            ->all();
    }

    /**
     * @return Builder<User>
     */
    private function volunteers(): Builder
    {
        return User::query()->where('role', Role::Volunteer);
    }

    private function toData(User $volunteer): VolunteerData
    {
        return new VolunteerData(
            $volunteer->id,
            $volunteer->name,
            $volunteer->username,
            $volunteer->department_id,
            $volunteer->active,
        );
    }
}
