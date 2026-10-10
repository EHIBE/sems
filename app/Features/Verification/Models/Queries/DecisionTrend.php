<?php

declare(strict_types=1);

namespace App\Features\Verification\Models\Queries;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Verification\DTOs\DecisionDayData;
use App\Features\Verification\Enums\VerificationDecision;
use App\Shared\Support\Clock;

final readonly class DecisionTrend
{
    public function __construct(
        private EventCatalog $events,
        private Decisions $decisions,
        private Clock $clock,
    ) {}

    /**
     * @return list<DecisionDayData> One entry per day, oldest first, ending today in the given timezone
     */
    public function days(int $days, string $timezone): array
    {
        $days = max(1, $days);
        $first = $this->clock->now()->setTimezone($timezone)->startOfDay()->subDays($days - 1);
        $labels = [];
        $approvals = [];
        $rejections = [];

        for ($offset = 0; $offset < $days; $offset++) {
            $day = $first->addDays($offset);
            $key = $day->format('Y-m-d');
            $labels[$key] = $day->format('j M');
            $approvals[$key] = 0;
            $rejections[$key] = 0;
        }

        $eventIds = array_map(static fn (EventData $event): int => $event->id, array_values($this->events->forCurrentEdition()));
        $kinds = [VerificationDecision::Approved, VerificationDecision::CorrectedApproved, VerificationDecision::ReopenApproved, VerificationDecision::Rejected];

        foreach ($this->decisions->since($eventIds, $first->setTimezone('UTC'), $kinds) as $decision) {
            $key = $decision->createdAt->setTimezone($timezone)->format('Y-m-d');

            if (! isset($labels[$key])) {
                continue;
            }

            if ($decision->decision->isApproval()) {
                $approvals[$key]++;

                continue;
            }

            $rejections[$key]++;
        }

        $series = [];

        foreach ($labels as $key => $label) {
            $series[] = new DecisionDayData($label, $approvals[$key], $rejections[$key]);
        }

        return $series;
    }
}
