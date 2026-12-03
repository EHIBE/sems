<?php

declare(strict_types=1);

namespace App\Features\Standings\Actions\Engines;

use App\Features\Standings\DTOs\DayOptionData;
use App\Features\Standings\DTOs\DayPointsData;
use App\Features\Standings\DTOs\DayPointsInput;
use App\Features\Standings\DTOs\DayPointsRowData;
use App\Features\Standings\DTOs\StandingRowData;
use App\Features\Standings\DTOs\StandingsData;
use App\Features\Standings\Enums\DayStatus;
use Carbon\CarbonImmutable;

final readonly class ComputeDayPoints
{
    public function execute(DayPointsInput $input): DayPointsData
    {
        $eventDays = $this->eventDays($input);
        $unscheduled = array_values(array_diff_key($input->scoredEvents, $eventDays));
        sort($unscheduled, SORT_STRING);

        if ($input->official?->isPercentage() === true) {
            return new DayPointsData([], null, DayStatus::NoEvents, [], [], $unscheduled, null, $input->official->computedAt, true);
        }

        $days = $this->days($input, $eventDays);
        $day = $this->selectedDay($input, array_keys($days));

        if ($day === null) {
            return new DayPointsData([], null, DayStatus::NoEvents, [], [], $unscheduled, null, $input->official?->computedAt, false);
        }

        $eventsOnDay = array_keys($eventDays, $day, true);
        $openEvents = $this->openEvents($input, $eventsOnDay);
        $status = $this->status($eventsOnDay, $openEvents);

        return new DayPointsData(
            days: array_values($days),
            day: $day,
            status: $status,
            rows: $this->rows($input, $eventDays, $day),
            openEvents: $openEvents,
            unscheduledEvents: $unscheduled,
            finalAt: $status === DayStatus::Final ? $this->finalAt($input, $eventsOnDay) : null,
            computedAt: $input->official?->computedAt,
            isPercentage: false,
        );
    }

    /**
     * @return array<int, string> Manila day of each scheduled scored event, keyed by event id
     */
    private function eventDays(DayPointsInput $input): array
    {
        $days = [];

        foreach ($input->spans as $eventId => $span) {
            if (isset($input->scoredEvents[$eventId])) {
                $days[$eventId] = $span->lastEndsAt->setTimezone($input->timezone)->toDateString();
            }
        }

        return $days;
    }

    /**
     * @param  array<int, string>  $eventDays
     * @return array<string, DayOptionData> Keyed by date, oldest first
     */
    private function days(DayPointsInput $input, array $eventDays): array
    {
        $numbers = [];

        foreach ($eventDays as $eventId => $date) {
            $numbers[$date] ??= null;
            $number = $input->spans[$eventId]->lastDay;

            if ($number !== null && ($numbers[$date] === null || (float) $number > (float) $numbers[$date])) {
                $numbers[$date] = $number;
            }
        }

        foreach ($input->official->rows ?? [] as $row) {
            foreach (array_keys([...$row->additionsByDay, ...$row->categoryDeductionsByDay]) as $date) {
                $numbers[$date] ??= null;
            }
        }

        ksort($numbers, SORT_STRING);

        $days = [];

        foreach ($numbers as $date => $number) {
            $days[$date] = new DayOptionData($date, $this->label($date, $number, $input->timezone));
        }

        return $days;
    }

    private function label(string $date, ?string $number, string $timezone): string
    {
        $text = CarbonImmutable::parse($date, $timezone)->format('D j M');

        return $number === null ? $text : 'Day '.rtrim(rtrim($number, '0'), '.').' · '.$text;
    }

    /**
     * @param  list<string>  $dates
     */
    private function selectedDay(DayPointsInput $input, array $dates): ?string
    {
        if ($input->requestedDay !== null && in_array($input->requestedDay, $dates, true)) {
            return $input->requestedDay;
        }

        $today = $input->now->setTimezone($input->timezone)->toDateString();
        $past = array_filter($dates, static fn (string $date): bool => $date <= $today);

        return $past === [] ? ($dates[0] ?? null) : max($past);
    }

    /**
     * @param  list<int>  $eventsOnDay
     * @return list<string>
     */
    private function openEvents(DayPointsInput $input, array $eventsOnDay): array
    {
        $official = [];

        foreach ($input->official->events ?? [] as $event) {
            $official[$event->eventId] = true;
        }

        $open = [];

        foreach ($eventsOnDay as $eventId) {
            if (! isset($official[$eventId]) || $input->spans[$eventId]->lastEndsAt->greaterThan($input->now)) {
                $open[] = $input->scoredEvents[$eventId];
            }
        }

        sort($open, SORT_STRING);

        return $open;
    }

    /**
     * @param  list<int>  $eventsOnDay
     * @param  list<string>  $openEvents
     */
    private function status(array $eventsOnDay, array $openEvents): DayStatus
    {
        if ($eventsOnDay === []) {
            return DayStatus::NoEvents;
        }

        return $openEvents === [] ? DayStatus::Final : DayStatus::Provisional;
    }

    /**
     * @param  list<int>  $eventsOnDay
     */
    private function finalAt(DayPointsInput $input, array $eventsOnDay): ?CarbonImmutable
    {
        $finalAt = $input->official?->computedAt;

        foreach ($eventsOnDay as $eventId) {
            $endsAt = $input->spans[$eventId]->lastEndsAt;
            $finalAt = $finalAt?->max($endsAt) ?? $endsAt;
        }

        return $finalAt;
    }

    /**
     * @param  array<int, string>  $eventDays
     * @return list<DayPointsRowData>
     */
    private function rows(DayPointsInput $input, array $eventDays, string $day): array
    {
        if (! $input->official instanceof StandingsData) {
            return [];
        }

        $projected = $this->projectedDayTenths($input->projected, $eventDays, $day);
        $totals = [];

        foreach ($input->official->rows as $row) {
            $totals[$row->teamId] = $this->totals($row, $eventDays, $day);
        }

        $isFirstDay = $this->isFirstDay($input->official, $eventDays, $day);
        $ranks = $this->ranks(array_map(static fn (array $total): int => $total['running'], $totals));
        $previousRanks = $this->ranks(array_map(static fn (array $total): int => $total['running'] - $total['day'], $totals));
        $rows = [];

        foreach ($input->official->rows as $row) {
            $rows[] = new DayPointsRowData(
                teamId: $row->teamId,
                teamCode: $row->teamCode,
                squadName: $row->squadName,
                rank: $ranks[$row->teamId],
                previousRank: $isFirstDay ? null : $previousRanks[$row->teamId],
                dayTenths: $totals[$row->teamId]['day'],
                runningTenths: $totals[$row->teamId]['running'],
                projectedDayTenths: $projected === null ? null : ($projected[$row->teamId] ?? 0),
            );
        }

        usort($rows, static fn (DayPointsRowData $one, DayPointsRowData $two): int => [$one->rank, $one->teamCode] <=> [$two->rank, $two->teamCode]);

        return $rows;
    }

    /**
     * @param  array<int, string>  $eventDays
     * @return array{day: int, running: int}
     */
    private function totals(StandingRowData $row, array $eventDays, string $day): array
    {
        $dayTenths = 0;
        $running = 0;

        foreach ($row->lines as $line) {
            $date = $eventDays[$line->eventId] ?? null;

            if ($date === null || $date > $day) {
                continue;
            }

            $running += $line->adjustedTenths();
            $dayTenths += $date === $day ? $line->adjustedTenths() : 0;
        }

        foreach ([[$row->additionsByDay, 1], [$row->categoryDeductionsByDay, -1]] as [$byDay, $sign]) {
            foreach ($byDay as $date => $tenths) {
                if ($date <= $day) {
                    $running += $sign * $tenths;
                    $dayTenths += $date === $day ? $sign * $tenths : 0;
                }
            }
        }

        return ['day' => $dayTenths, 'running' => $running];
    }

    /**
     * @param  array<int, string>  $eventDays
     * @return array<int, int>|null
     */
    private function projectedDayTenths(?StandingsData $projected, array $eventDays, string $day): ?array
    {
        if (! $projected instanceof StandingsData || $projected->isPercentage()) {
            return null;
        }

        $tenths = [];

        foreach ($projected->rows as $row) {
            $tenths[$row->teamId] = $this->totals($row, $eventDays, $day)['day'];
        }

        return $tenths;
    }

    /**
     * @param  array<int, string>  $eventDays
     */
    private function isFirstDay(StandingsData $official, array $eventDays, string $day): bool
    {
        $earlier = array_filter($eventDays, static fn (string $date): bool => $date < $day);

        foreach ($official->rows as $row) {
            $earlier = [...$earlier, ...array_filter(array_map(strval(...), array_keys([...$row->additionsByDay, ...$row->categoryDeductionsByDay])), static fn (string $date): bool => $date < $day)];
        }

        return $earlier === [];
    }

    /**
     * @param  array<int, int>  $tenthsByTeam
     * @return array<int, int> Standard competition rank keyed by team id, tied totals share a rank
     */
    private function ranks(array $tenthsByTeam): array
    {
        $sorted = $tenthsByTeam;
        arsort($sorted, SORT_NUMERIC);

        $ranks = [];
        $position = 0;
        $rank = 0;
        $previous = null;

        foreach ($sorted as $teamId => $tenths) {
            $position++;
            $rank = $tenths === $previous ? $rank : $position;
            $ranks[$teamId] = $rank;
            $previous = $tenths;
        }

        return $ranks;
    }
}
