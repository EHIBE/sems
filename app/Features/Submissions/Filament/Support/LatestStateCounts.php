<?php

declare(strict_types=1);

namespace App\Features\Submissions\Filament\Support;

use App\Features\Submissions\Models\ResultVersion;

final class LatestStateCounts
{
    /**
     * @return array<string, int>
     */
    public static function of(ResultListingContext $context): array
    {
        $eventIds = $context->eventIds();

        if ($eventIds === []) {
            return [];
        }

        $counts = [];

        $latest = LatestVersionPerScope::apply(ResultVersion::query()->whereIn('event_id', $eventIds))
            ->get(['id', 'event_id', 'scope_key', 'version_number', 'state']);

        foreach ($latest as $version) {
            $counts[$version->state->value] = ($counts[$version->state->value] ?? 0) + 1;
        }

        return $counts;
    }
}
