<?php

declare(strict_types=1);

namespace App\Features\Accounts\Contracts;

use App\Features\Accounts\DTOs\VolunteerData;

interface VolunteerList
{
    /**
     * @return array<int, VolunteerData>
     */
    public function active(): array;

    public function find(int $id): ?VolunteerData;

    /**
     * @param  array<int, int>  $ids
     * @return array<int, VolunteerData>
     */
    public function byIds(array $ids): array;
}
