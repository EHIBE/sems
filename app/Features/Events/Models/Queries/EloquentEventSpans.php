<?php

declare(strict_types=1);

namespace App\Features\Events\Models\Queries;

use App\Features\Events\Contracts\EventSpans;
use App\Features\Events\Contracts\RoundSchedule;
use App\Features\Events\DTOs\EventSpanData;
use App\Features\Events\Models\EventSession;

final readonly class EloquentEventSpans implements EventSpans
{
    public function __construct(private RoundSchedule $rounds) {}

    public function forEvents(array $eventIds): array
    {
        if ($eventIds === []) {
            return [];
        }

        $spans = $this->rounds->spans($eventIds);

        $rows = EventSession::query()
            ->whereIn('event_id', array_values(array_unique($eventIds)))
            ->groupBy('event_id')
            ->selectRaw('event_id, min(starts_at) as first_starts_at, max(coalesce(ends_at, starts_at)) as last_ends_at, min(day_number) as first_day, max(day_number) as last_day')
            ->toBase()
            ->get();

        foreach ($rows as $row) {
            $span = EventSpanData::fromAggregate($row);

            if ($span instanceof EventSpanData && is_numeric($row->event_id)) {
                $spans[(int) $row->event_id] = EventSpanData::merge($spans[(int) $row->event_id] ?? null, $span);
            }
        }

        return array_filter($spans);
    }
}
