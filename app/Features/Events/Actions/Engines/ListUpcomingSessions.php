<?php

declare(strict_types=1);

namespace App\Features\Events\Actions\Engines;

use App\Features\Events\DTOs\PublicScheduleData;
use App\Features\Events\DTOs\PublicSessionData;
use Carbon\CarbonImmutable;

/**
 * The sessions of the public schedule that have not ended, the soonest first. A session without an end time ends when it starts.
 */
final readonly class ListUpcomingSessions
{
    /**
     * @return list<PublicSessionData>
     */
    public function execute(PublicScheduleData $schedule, CarbonImmutable $now, int $limit): array
    {
        $upcoming = array_values(array_filter(
            $schedule->sessions,
            static fn (PublicSessionData $session): bool => ($session->endsAt ?? $session->startsAt)->greaterThan($now),
        ));

        usort($upcoming, static fn (PublicSessionData $left, PublicSessionData $right): int => $left->startsAt->getTimestamp() <=> $right->startsAt->getTimestamp());

        return array_slice($upcoming, 0, max(0, $limit));
    }
}
