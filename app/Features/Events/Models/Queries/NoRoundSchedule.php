<?php

declare(strict_types=1);

namespace App\Features\Events\Models\Queries;

use App\Features\Events\Contracts\RoundSchedule;

final readonly class NoRoundSchedule implements RoundSchedule
{
    public function forEvents(array $eventIds): array
    {
        return [];
    }

    public function findMany(array $roundIds): array
    {
        return [];
    }

    public function spans(array $eventIds): array
    {
        return [];
    }
}
