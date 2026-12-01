<?php

declare(strict_types=1);

namespace App\Features\Standings\Models\Queries;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\Contracts\EventSpans;
use App\Features\Standings\Actions\Engines\ComputeDayPoints;
use App\Features\Standings\Contracts\DayPointsQuery;
use App\Features\Standings\Contracts\StandingsQuery;
use App\Features\Standings\DTOs\DayPointsData;
use App\Features\Standings\DTOs\DayPointsInput;
use App\Features\Standings\Enums\StandingView;
use App\Shared\Support\Clock;

final readonly class EloquentDayPointsQuery implements DayPointsQuery
{
    public function __construct(
        private StandingsQuery $standings,
        private EventCatalog $catalog,
        private EventSpans $spans,
        private ComputeDayPoints $engine,
        private Clock $clock,
        private string $timezone = 'Asia/Manila',
    ) {}

    public function forEdition(int $editionId, ?string $day = null): DayPointsData
    {
        $scored = [];

        foreach ($this->catalog->forEdition($editionId) as $event) {
            if ($event->countsTowardStandings()) {
                $scored[$event->id] = $event->name;
            }
        }

        return $this->engine->execute(new DayPointsInput(
            official: $this->standings->latest($editionId, StandingView::Official),
            projected: $this->standings->latest($editionId, StandingView::Projected),
            scoredEvents: $scored,
            spans: $this->spans->forEvents(array_keys($scored)),
            requestedDay: $day,
            now: $this->clock->now(),
            timezone: $this->timezone,
        ));
    }
}
