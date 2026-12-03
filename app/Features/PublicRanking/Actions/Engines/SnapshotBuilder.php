<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Actions\Engines;

use App\Features\Directory\DTOs\CategoryData;
use App\Features\PublicRanking\DTOs\CurtainData;
use App\Features\PublicRanking\DTOs\SnapshotInput;
use App\Features\PublicRanking\Enums\CurtainMode;
use App\Features\Standings\Actions\Engines\RankByCategory;
use App\Features\Standings\DTOs\AwardeeData;
use App\Features\Standings\DTOs\EventRankData;
use App\Features\Standings\DTOs\StandingEventData;
use App\Features\Standings\DTOs\StandingRowData;

/**
 * @phpstan-type RankLine array{rank: int, code: string}
 * @phpstan-type TeamLine array{code: string, name: string, squad_name: string, colors: array{fill: string|null, text: string|null, outline: string|null}, logo: string|null}
 * @phpstan-type StandingLine array{rank: int, team: TeamLine|null, points: float, score_percent?: float, gold: int, silver: int, bronze: int, events_counted: int, tied: bool}
 * @phpstan-type RecentLine array{event: string, category: string, ranks: list<RankLine>, released_at: string, corrected: bool, previous_ranks: list<RankLine>}
 * @phpstan-type HistoryLine array{day: string, points: list<array{code: string, points: float}>}
 * @phpstan-type CurtainLine array{mode: string, headline: string, message: string|null, reveal_at: string|null, follow_url?: string}
 * @phpstan-type CategoryLine array{name: string, color: string, rows: list<array{code: string, points: float, rank: int, tied: bool}>}
 * @phpstan-type AwardLine array{award: string, event: string, code: string|null, name: string|null, points: float, awarded_on: string}
 * @phpstan-type SnapshotPayload array{schema_version: int, edition: array{id: int, name: string, year: int}, generated_at: string, version: int, final: bool, scoring_method?: string, standings: list<StandingLine>, recent: list<RecentLine>, awards?: list<AwardLine>, categories?: list<CategoryLine>, history: list<HistoryLine>, notes: list<string>, curtain?: CurtainLine}
 */
final readonly class SnapshotBuilder
{
    public const int SCHEMA_VERSION = 2;

    private const string TIE_NOTE = '%s are tied on points and every tie-break rule. %s will decide.';

    private const string PERCENTAGE_TIE_NOTE = '%s are tied on the overall score and every tie-break rule. %s will decide.';

    public function __construct(private RankByCategory $byCategory = new RankByCategory) {}

    /**
     * @return SnapshotPayload
     */
    public function execute(SnapshotInput $input): array
    {
        $head = [
            'schema_version' => self::SCHEMA_VERSION,
            'edition' => ['id' => $input->edition->id, 'name' => $input->edition->name, 'year' => $input->edition->year],
            'generated_at' => $input->generatedAt->setTimezone($input->timezone)->toIso8601String(),
            'version' => $input->version,
            'final' => $input->final,
        ];
        $percentage = $input->standings->isPercentage();

        if ($percentage) {
            $head['scoring_method'] = $input->standings->method->value;
        }

        $curtain = $input->curtain;

        if (! $curtain instanceof CurtainData) {
            return $head + [
                'standings' => array_values(array_map(fn (StandingRowData $row): array => $this->standing($row, $input->logos), $input->standings->rows)),
                'recent' => $this->recent($input),
            ] + $this->awards($input, withTeams: true) + $this->categories($input) + [
                'history' => $percentage ? [] : $this->history($input),
                'notes' => $this->notes($input->standings->rows, $percentage ? self::PERCENTAGE_TIE_NOTE : self::TIE_NOTE, $input->tabulatorLabel),
            ];
        }

        return $head + [
            'standings' => $curtain->mode === CurtainMode::Anonymous ? $this->anonymous($input->standings->rows) : [],
            'recent' => $this->recent($input),
        ] + ($curtain->mode === CurtainMode::Anonymous ? $this->awards($input, withTeams: false) : []) + [
            'history' => [],
            'notes' => [],
            'curtain' => [
                'mode' => $curtain->mode->value,
                'headline' => $curtain->headline,
                'message' => $curtain->message,
                'reveal_at' => $curtain->revealAt?->setTimezone($input->timezone)->toIso8601String(),
            ] + ($curtain->followUrl === null ? [] : ['follow_url' => $curtain->followUrl]),
        ];
    }

    /**
     * @param  array<int, StandingRowData>  $rows
     * @return list<StandingLine>
     */
    private function anonymous(array $rows): array
    {
        $lines = [];

        foreach ($rows as $row) {
            $line = $this->standing($row, []);
            $line['team'] = null;
            $lines[] = $line;
        }

        usort($lines, static fn (array $left, array $right): int => [$left['rank'], $right['points'], $right['gold'], $right['silver'], $right['bronze'], $right['events_counted']]
            <=> [$right['rank'], $left['points'], $left['gold'], $left['silver'], $left['bronze'], $left['events_counted']]);

        return $lines;
    }

    /**
     * @param  array<string, string>  $logos
     * @return StandingLine
     */
    private function standing(StandingRowData $row, array $logos): array
    {
        $line = [
            'rank' => $row->rank,
            'team' => [
                'code' => $row->teamCode,
                'name' => $row->teamName,
                'squad_name' => $row->squadName,
                'colors' => [
                    'fill' => $row->colorFill,
                    'text' => $row->colorText,
                    'outline' => $row->colorOutline,
                ],
                'logo' => $logos[$row->teamCode] ?? null,
            ],
            'points' => $row->totalPointsTenths / 10.0,
        ];

        if ($row->scoreHundredths !== null) {
            $line['score_percent'] = $row->scoreHundredths / 100.0;
        }

        return $line + [
            'gold' => $row->gold,
            'silver' => $row->silver,
            'bronze' => $row->bronze,
            'events_counted' => $row->eventsCounted,
            'tied' => $row->tied,
        ];
    }

    /**
     * @return list<RecentLine>
     */
    private function recent(SnapshotInput $input): array
    {
        $released = [];

        foreach ($input->standings->events as $event) {
            if ($event->releasedAt !== null && ! $event->releasedAt->greaterThan($input->generatedAt)) {
                $released[] = $event;
            }
        }

        usort(
            $released,
            static fn (StandingEventData $left, StandingEventData $right): int => ($right->releasedAt?->getTimestamp() ?? 0) <=> ($left->releasedAt?->getTimestamp() ?? 0),
        );

        return array_map(
            fn (StandingEventData $event): array => $this->recentLine($event, $input),
            array_slice($released, 0, max(0, $input->recentLimit)),
        );
    }

    /**
     * The key stays out of the document while there is no awardee, so a document without awards is as before.
     *
     * @return array{awards?: list<AwardLine>}
     */
    private function awards(SnapshotInput $input, bool $withTeams): array
    {
        if ($input->awards === []) {
            return [];
        }

        $codes = array_column(array_map(static fn (StandingRowData $row): array => [$row->teamId, $row->teamCode], $input->standings->rows), 1, 0);

        return ['awards' => array_map(static fn (AwardeeData $awardee): array => [
            'award' => $awardee->awardTitle,
            'event' => $awardee->eventName,
            'code' => $withTeams ? ($codes[$awardee->teamId] ?? null) : null,
            'name' => $awardee->winnerNames === [] ? null : implode(', ', $awardee->winnerNames),
            'points' => $awardee->pointsTenths / 10.0,
            'awarded_on' => $awardee->awardedOn,
        ], $input->awards)];
    }

    /**
     * The key stays out of the document while the organizer keeps the filter off, and lists only categories with a counted event.
     *
     * @return array{categories?: list<CategoryLine>}
     */
    private function categories(SnapshotInput $input): array
    {
        $counted = array_flip($this->byCategory->countedCategories($input->standings->rows));
        $shown = array_values(array_filter($input->categories, static fn (CategoryData $category): bool => isset($counted[$category->id])));

        if ($shown === []) {
            return [];
        }

        usort($shown, static fn (CategoryData $left, CategoryData $right): int => [$left->sort, $left->id] <=> [$right->sort, $right->id]);

        return ['categories' => array_map(fn (CategoryData $category): array => [
            'name' => $category->name,
            'color' => $category->colorToken,
            'rows' => array_map(static fn (StandingRowData $row): array => [
                'code' => $row->teamCode,
                'points' => $row->totalPointsTenths / 10.0,
                'rank' => $row->rank,
                'tied' => $row->tied,
            ], $this->byCategory->execute($input->standings->rows, $category->id)),
        ], $shown)];
    }

    /**
     * @return list<HistoryLine>
     */
    private function history(SnapshotInput $input): array
    {
        $eventsByDay = [];

        foreach ($input->standings->events as $event) {
            if ($event->releasedAt !== null && ! $event->releasedAt->greaterThan($input->generatedAt)) {
                $eventsByDay[$event->releasedAt->setTimezone($input->timezone)->toDateString()][] = $event->eventId;
            }
        }

        $today = $input->generatedAt->setTimezone($input->timezone)->toDateString();

        foreach ($input->standings->rows as $row) {
            foreach (array_map(strval(...), array_keys([...$row->additionsByDay, ...$row->categoryDeductionsByDay])) as $day) {
                if ($day <= $today) {
                    $eventsByDay[$day] ??= [];
                }
            }
        }

        ksort($eventsByDay, SORT_STRING);

        $tenths = [];
        $history = [];

        foreach ($eventsByDay as $day => $eventIds) {
            $points = [];

            foreach ($input->standings->rows as $row) {
                $tenths[$row->teamCode] = ($tenths[$row->teamCode] ?? 0) + $this->tenthsFrom($row, $eventIds) + ($row->additionsByDay[$day] ?? 0) - ($row->categoryDeductionsByDay[$day] ?? 0);
                $points[] = ['code' => $row->teamCode, 'points' => $tenths[$row->teamCode] / 10.0];
            }

            $history[] = ['day' => $day, 'points' => $points];
        }

        return $history;
    }

    /**
     * @param  list<int>  $eventIds
     */
    private function tenthsFrom(StandingRowData $row, array $eventIds): int
    {
        $sum = 0;

        foreach ($row->lines as $line) {
            $sum += in_array($line->eventId, $eventIds, true) ? $line->adjustedTenths() : 0;
        }

        return $sum;
    }

    /**
     * @return RecentLine
     */
    private function recentLine(StandingEventData $event, SnapshotInput $input): array
    {
        $releasedAt = $event->releasedAt ?? $input->generatedAt;

        return [
            'event' => $event->eventName,
            'category' => $event->categoryName,
            'ranks' => $this->ranks($event->ranks),
            'released_at' => $releasedAt->setTimezone($input->timezone)->toIso8601String(),
            'corrected' => $event->corrected,
            'previous_ranks' => $event->corrected && $releasedAt->addHours($input->noteHours)->greaterThan($input->generatedAt)
                ? $this->ranks($event->previousRanks)
                : [],
        ];
    }

    /**
     * @param  array<int, EventRankData>  $ranks
     * @return list<RankLine>
     */
    private function ranks(array $ranks): array
    {
        return array_values(array_map(
            static fn (EventRankData $rank): array => ['rank' => $rank->rank, 'code' => $rank->teamCode],
            $ranks,
        ));
    }

    /**
     * @param  array<int, StandingRowData>  $rows
     * @return list<string>
     */
    private function notes(array $rows, string $template, string $tabulatorLabel): array
    {
        /** @var array<int, list<string>> $groups */
        $groups = [];

        foreach ($rows as $row) {
            if ($row->tied) {
                $groups[$row->rank][] = $row->teamCode;
            }
        }

        ksort($groups);

        $notes = [];

        foreach ($groups as $codes) {
            if (count($codes) > 1) {
                $notes[] = sprintf($template, $this->joined($codes), $tabulatorLabel);
            }
        }

        return $notes;
    }

    /**
     * @param  list<string>  $codes
     */
    private function joined(array $codes): string
    {
        $last = array_pop($codes) ?? '';

        return $codes === [] ? $last : implode(', ', $codes).' and '.$last;
    }
}
