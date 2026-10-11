<?php

declare(strict_types=1);

namespace App\Features\Verification\Filament\Support;

use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\DTOs\ReviewQueueFilter;

final class QueueFilters
{
    /**
     * @param  array<mixed, mixed>|null  $state  The state Filament keeps for the table filters
     */
    public static function from(?array $state): ReviewQueueFilter
    {
        $state ??= [];
        $stateValue = self::value($state, 'state');

        return new ReviewQueueFilter(
            categoryId: self::integer($state, 'category_id'),
            eventId: self::integer($state, 'event_id'),
            state: is_string($stateValue) ? VersionState::tryFrom($stateValue) : null,
            volunteerId: self::integer($state, 'volunteer_id'),
        );
    }

    /**
     * @param  array<mixed, mixed>  $state
     */
    public static function integer(array $state, string $name): ?int
    {
        $value = self::value($state, $name);

        return is_numeric($value) ? (int) $value : null;
    }

    /**
     * @param  array<mixed, mixed>  $state
     */
    public static function value(array $state, string $name): mixed
    {
        $filter = $state[$name] ?? null;

        return is_array($filter) ? ($filter['value'] ?? null) : null;
    }
}
