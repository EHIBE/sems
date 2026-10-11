<?php

declare(strict_types=1);

namespace App\Features\Judging\Support;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Judging\DTOs\JudgeDirectoryRow;
use App\Features\Judging\Models\Judge;
use App\Features\Judging\Models\JudgeAssignment;
use App\Features\Judging\Models\JudgingSetup;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;

final readonly class JudgeDirectory
{
    public function __construct(
        private EventCatalog $events,
        private Clock $clock,
    ) {}

    /**
     * @param  string  $search  Narrows the rows to those whose handle, name, affiliation or event name contains the text, ignoring case
     * @return list<JudgeDirectoryRow> Every assignment of the judged events of the current edition, ordered by handle and event
     */
    public function rows(string $search = ''): array
    {
        $events = [];

        foreach ($this->events->forCurrentEdition() as $event) {
            if ($event->isJudged) {
                $events[$event->id] = $event;
            }
        }

        $eventBySetup = $this->eventBySetup(array_keys($events));

        if ($eventBySetup === []) {
            return [];
        }

        $now = $this->clock->now();
        $needle = mb_strtolower(trim($search));
        $rows = [];

        foreach (JudgeAssignment::query()->whereIn('judging_setup_id', array_keys($eventBySetup))->with('judge')->get() as $assignment) {
            $event = $events[$eventBySetup[$assignment->judging_setup_id]] ?? null;

            if (! $event instanceof EventData) {
                continue;
            }

            $row = $this->row($assignment, $assignment->judge, $event, $now);

            if ($this->matches($row, $needle)) {
                $rows[] = $row;
            }
        }

        usort($rows, static fn (JudgeDirectoryRow $left, JudgeDirectoryRow $right): int => [$left->handle, $left->eventName, $left->assignmentId] <=> [$right->handle, $right->eventName, $right->assignmentId]);

        return $rows;
    }

    private function matches(JudgeDirectoryRow $row, string $needle): bool
    {
        if ($needle === '') {
            return true;
        }

        return array_any([$row->handle, $row->name, $row->affiliation ?? '', $row->eventName], fn (string $text): bool => str_contains(mb_strtolower($text), $needle));
    }

    /**
     * @param  list<int>  $eventIds
     * @return array<int, int> Event id keyed by setup id
     */
    private function eventBySetup(array $eventIds): array
    {
        $eventBySetup = [];

        if ($eventIds === []) {
            return $eventBySetup;
        }

        foreach (JudgingSetup::query()->whereIn('event_id', $eventIds)->get(['id', 'event_id']) as $setup) {
            $eventBySetup[$setup->id] = $setup->event_id;
        }

        return $eventBySetup;
    }

    private function row(JudgeAssignment $assignment, Judge $judge, EventData $event, CarbonImmutable $now): JudgeDirectoryRow
    {
        return new JudgeDirectoryRow(
            $assignment->id,
            $judge->id,
            $judge->handle,
            $judge->name,
            $judge->affiliation,
            $event->id,
            $event->name,
            $assignment->pin_issued_at,
            $assignment->isActive(),
            $judge->failed_attempts,
            $judge->locked_until,
            $judge->isLockedOut($now),
        );
    }
}
