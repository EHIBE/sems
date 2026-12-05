<?php

declare(strict_types=1);

namespace App\Filament\Components\Queries;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Judging\DTOs\RoundProgressRow;
use App\Features\Judging\Support\ProgressBoard;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Standings\Contracts\StandingsQuery;
use App\Features\Standings\DTOs\EventPointsLineData;
use App\Features\Standings\DTOs\StandingRowData;
use App\Features\Standings\DTOs\StandingsData;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Support\PercentText;
use App\Features\Standings\Support\PointsText;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\VersionState;

final readonly class ConsolidationBoard
{
    public const string KIND_EVENT = 'event';

    public const string KIND_CATEGORY = 'category';

    public const string KIND_ADDITIONS = 'additions';

    public const string KIND_OVERALL = 'overall';

    private const int FINAL_SCOPE = 0;

    public function __construct(
        private EventCatalog $events,
        private ResultVersions $versions,
        private StandingsQuery $standings,
        private ProgressBoard $judging,
    ) {}

    /**
     * Team codes keyed by team id, best rank first, and one row per scored event, one total row per category, one additions row when any team has one and one overall row.
     * A row holds kind, category, event, event_id, status, tone, is_judged, version_id (the latest final result version of an event row) and one cell per team keyed "team_{id}".
     * A preview replaces the stored standings of the view, for the tally toggles.
     *
     * @return array{teams: array<int, string>, rows: array<string, array<string, mixed>>}
     */
    public function of(int $editionId, StandingView $view, ?StandingsData $preview = null): array
    {
        $events = $this->scoredEvents($editionId);
        $eventIds = array_map(static fn (EventData $event): int => $event->id, $events);
        $standings = $preview ?? $this->standings->latest($editionId, $view);
        $teams = $this->teams($eventIds, $standings);
        $lines = $this->linesByEvent($standings);
        $versions = $this->versions->latestPerScopeForEvents($eventIds);
        $rounds = $this->judgedRoundsByEvent();
        $rows = [];
        $categoryEvents = [];

        foreach ($events as $event) {
            $categoryEvents[$event->categoryId][] = $event;
        }

        foreach ($categoryEvents as $categoryId => $inCategory) {
            foreach ($inCategory as $event) {
                $rows['event_'.$event->id] = $this->eventRow($event, $teams, $lines[$event->id] ?? [], $versions[$event->id][self::FINAL_SCOPE] ?? null, $rounds[$event->id] ?? []);
            }

            $rows['category_'.$categoryId] = $this->categoryRow($inCategory, $teams, $lines);
        }

        if ($this->hasAdditions($standings)) {
            $rows['additions'] = $this->additionsRow($teams, $standings);
        }

        if ($events !== []) {
            $rows['overall'] = $this->overallRow($teams, $standings);
        }

        return ['teams' => $teams, 'rows' => $rows];
    }

    /**
     * @return list<EventData> The scored events of the edition, by category then name
     */
    private function scoredEvents(int $editionId): array
    {
        $events = array_values(array_filter($this->events->forEdition($editionId), static fn (EventData $event): bool => $event->countsTowardStandings()));

        usort($events, static fn (EventData $left, EventData $right): int => [$left->categoryName, $left->name, $left->id] <=> [$right->categoryName, $right->name, $right->id]);

        return $events;
    }

    /**
     * @param  list<int>  $eventIds
     * @return array<int, string>
     */
    private function teams(array $eventIds, ?StandingsData $standings): array
    {
        $teams = [];

        foreach ($standings->rows ?? [] as $row) {
            $teams[$row->teamId] = $row->teamCode;
        }

        $others = [];

        foreach ($this->events->entriesForEvents($eventIds) as $entries) {
            foreach ($entries as $entry) {
                if (! isset($teams[$entry->teamId])) {
                    $others[$entry->teamId] = $entry->teamCode;
                }
            }
        }

        asort($others);

        return $teams + $others;
    }

    /**
     * @return array<int, array<int, list<EventPointsLineData>>> Lines keyed by event id, then team id, one for each entry of the team
     */
    private function linesByEvent(?StandingsData $standings): array
    {
        $lines = [];

        foreach ($standings->rows ?? [] as $row) {
            foreach ($row->lines as $line) {
                $lines[$line->eventId][$row->teamId][] = $line;
            }
        }

        return $lines;
    }

    /**
     * @return array<int, list<RoundProgressRow>>
     */
    private function judgedRoundsByEvent(): array
    {
        $rounds = [];

        foreach ($this->judging->rows() as $row) {
            $rounds[$row->eventId][] = $row;
        }

        return $rounds;
    }

    /**
     * @param  array<int, string>  $teams
     * @param  array<int, list<EventPointsLineData>>  $lines
     * @param  list<RoundProgressRow>  $rounds
     * @return array<string, mixed>
     */
    private function eventRow(EventData $event, array $teams, array $lines, ?ResultVersionData $final, array $rounds): array
    {
        $row = [
            'kind' => self::KIND_EVENT,
            'category' => $event->categoryName,
            'event' => $event->name,
            'event_id' => $event->id,
            'status' => $this->status($event, $final, $rounds),
            'tone' => $this->tone($event, $final),
            'is_judged' => $rounds !== [],
            'version_id' => $final?->id,
        ];

        foreach (array_keys($teams) as $teamId) {
            $teamLines = $lines[$teamId] ?? [];
            $row['team_'.$teamId] = $teamLines === [] ? '-' : implode('; ', array_map($this->placeText(...), $teamLines));
        }

        return $row;
    }

    /**
     * @param  list<RoundProgressRow>  $rounds
     */
    private function status(EventData $event, ?ResultVersionData $final, array $rounds): string
    {
        if ($event->isLocked()) {
            return 'Locked';
        }

        if ($final instanceof ResultVersionData) {
            return $final->state->getLabel().($final->corrected ? ', corrected' : '');
        }

        if ($rounds !== []) {
            return implode('. ', array_map(static fn (RoundProgressRow $round): string => $round->roundName.': '.$round->progressText(), $rounds));
        }

        return 'No result yet';
    }

    private function tone(EventData $event, ?ResultVersionData $final): string
    {
        return match (true) {
            $event->isLocked(), $final?->state === VersionState::Approved, $final?->state === VersionState::Locked => 'success',
            $final?->state === VersionState::Rejected => 'danger',
            ! $final instanceof ResultVersionData => 'gray',
            default => 'warning',
        };
    }

    private function placeText(EventPointsLineData $line): string
    {
        $place = $line->status !== EntryStatus::Competing || $line->displayedRank === null
            ? ucfirst(str_replace('_', ' ', $line->status->value))
            : $this->ordinal($line->displayedRank);

        return $place.', '.PointsText::fromTenths($line->pointsTenths).$this->deductionText($line);
    }

    private function deductionText(EventPointsLineData $line): string
    {
        if ($line->deductedTenths === 0) {
            return '';
        }

        $text = ', less '.PointsText::fromTenths($line->deductedTenths).' = '.PointsText::fromTenths($line->adjustedTenths());

        return $line->adjustedTenths() < 0 ? $text.', deductions exceed points' : $text;
    }

    /**
     * @param  list<EventData>  $inCategory
     * @param  array<int, string>  $teams
     * @param  array<int, array<int, list<EventPointsLineData>>>  $lines
     * @return array<string, mixed>
     */
    private function categoryRow(array $inCategory, array $teams, array $lines): array
    {
        $first = $inCategory[0];
        $totals = array_fill_keys(array_keys($teams), 0);

        foreach ($inCategory as $event) {
            foreach ($lines[$event->id] ?? [] as $teamId => $teamLines) {
                foreach ($teamLines as $line) {
                    $totals[$teamId] = ($totals[$teamId] ?? 0) + $line->adjustedTenths();
                }
            }
        }

        $row = [
            'kind' => self::KIND_CATEGORY,
            'category' => $first->categoryName,
            'event' => $first->categoryName.' total',
            'event_id' => null,
            'status' => count($inCategory).' '.(count($inCategory) === 1 ? 'event' : 'events'),
            'tone' => 'gray',
            'is_judged' => false,
        ];

        foreach ($totals as $teamId => $tenths) {
            $row['team_'.$teamId] = $this->ordinal($this->rankOf($tenths, $totals)).', '.PointsText::fromTenths($tenths);
        }

        return $row;
    }

    /**
     * @param  array<int, string>  $teams
     * @return array<string, mixed>
     */
    private function overallRow(array $teams, ?StandingsData $standings): array
    {
        $byTeam = [];

        foreach ($standings->rows ?? [] as $standing) {
            $byTeam[$standing->teamId] = $standing;
        }

        $row = [
            'kind' => self::KIND_OVERALL,
            'category' => 'Overall',
            'event' => 'Overall standing',
            'event_id' => null,
            'status' => $standings instanceof StandingsData ? 'From the standings' : 'No standings yet',
            'tone' => 'gray',
            'is_judged' => false,
        ];

        foreach (array_keys($teams) as $teamId) {
            $standing = $byTeam[$teamId] ?? null;
            $row['team_'.$teamId] = $standing instanceof StandingRowData ? $this->overallText($standing) : '-';
        }

        return $row;
    }

    private function hasAdditions(?StandingsData $standings): bool
    {
        return array_any($standings->rows ?? [], static fn (StandingRowData $row): bool => $row->additionsTenths !== 0);
    }

    /**
     * @param  array<int, string>  $teams
     * @return array<string, mixed>
     */
    private function additionsRow(array $teams, ?StandingsData $standings): array
    {
        $tenths = [];

        foreach ($standings->rows ?? [] as $standing) {
            $tenths[$standing->teamId] = $standing->additionsTenths;
        }

        $row = [
            'kind' => self::KIND_ADDITIONS,
            'category' => 'Additions',
            'event' => 'Additions',
            'event_id' => null,
            'status' => 'Special awards and daily rankings, added to the total only',
            'tone' => 'gray',
            'is_judged' => false,
        ];

        foreach (array_keys($teams) as $teamId) {
            $row['team_'.$teamId] = ($tenths[$teamId] ?? 0) === 0 ? '-' : PointsText::fromTenths($tenths[$teamId]);
        }

        return $row;
    }

    private function overallText(StandingRowData $standing): string
    {
        $text = $this->ordinal($standing->rank).($standing->tied ? ' (tied)' : '').', '.PointsText::fromTenths($standing->totalPointsTenths);

        return $standing->scoreHundredths === null ? $text : $text.', '.PercentText::fromHundredths($standing->scoreHundredths).' %';
    }

    /**
     * @param  array<int, int>  $totals
     */
    private function rankOf(int $tenths, array $totals): int
    {
        return 1 + count(array_filter($totals, static fn (int $other): bool => $other > $tenths));
    }

    private function ordinal(int $rank): string
    {
        $suffix = match (true) {
            in_array($rank % 100, [11, 12, 13], true) => 'th',
            $rank % 10 === 1 => 'st',
            $rank % 10 === 2 => 'nd',
            $rank % 10 === 3 => 'rd',
            default => 'th',
        };

        return $rank.$suffix;
    }
}
