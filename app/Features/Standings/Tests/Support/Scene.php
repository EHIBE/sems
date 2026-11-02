<?php

declare(strict_types=1);

namespace App\Features\Standings\Tests\Support;

use App\Features\Editions\DTOs\CategoryWeightData;
use App\Features\Editions\DTOs\OverallScoringData;
use App\Features\Editions\DTOs\TieBreakRuleData;
use App\Features\Editions\Enums\OverallScoringMethod;
use App\Features\Editions\Enums\TieRuleType;
use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\TiePolicy;
use App\Features\Scoring\Actions\Engines\ComputeEventPoints;
use App\Features\Scoring\DTOs\EntryResultData;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Standings\Actions\Engines\ComputeOverallScores;
use App\Features\Standings\Actions\Engines\ComputeStandings;
use App\Features\Standings\DTOs\ComputeStandingsInput;
use App\Features\Standings\DTOs\ComputeStandingsResult;
use App\Features\Standings\DTOs\StandingDepartmentInput;
use App\Features\Standings\DTOs\StandingEventInput;
use App\Features\Standings\DTOs\StandingRowData;
use App\Features\Standings\DTOs\TieDecisionInput;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Support\TieBreakOrdering;
use Carbon\CarbonImmutable;
use LogicException;

final class Scene
{
    public const int BC = 1;

    public const int CEAT = 2;

    public const int CEAS = 3;

    public const int SHS = 4;

    public const int CHS = 5;

    public static function engine(): ComputeStandings
    {
        return new ComputeStandings(new ComputeEventPoints, new TieBreakOrdering, new ComputeOverallScores);
    }

    /**
     * @return array<int, StandingDepartmentInput>
     */
    public static function departments(): array
    {
        return [
            self::BC => self::department(self::BC, 'BC', 'Business College', 'Red Lions', '#C8102E'),
            self::CEAT => self::department(self::CEAT, 'CEAT', 'Engineering, Architecture and Technology', 'Orange Foxes', '#F28C28'),
            self::CEAS => self::department(self::CEAS, 'CEAS', 'Arts and Sciences', 'Black Mantas', '#111111'),
            self::SHS => self::department(self::SHS, 'SHS', 'Senior High School', 'Blue Hawks', '#1D4ED8'),
            self::CHS => self::department(self::CHS, 'CHS', 'Cooperative High School', 'Green Wolves', '#15803D'),
        ];
    }

    public static function department(int $id, string $code, string $name, string $teamName, ?string $fill = null): StandingDepartmentInput
    {
        return new StandingDepartmentInput($id, $code, $name, $teamName, $fill, '#FFFFFF', null);
    }

    /**
     * @return array<int, int>
     */
    public static function points(int ...$points): array
    {
        return self::tenths(...array_map(static fn (int $whole): int => $whole * 10, $points));
    }

    /**
     * @return array<int, int>
     */
    public static function tenths(int ...$tenths): array
    {
        $table = [];

        foreach (array_values($tenths) as $index => $value) {
            $table[$index + 1] = $value;
        }

        return $table;
    }

    /**
     * @param  array<int, int|EntryStatus>  $placements  Department id to rank, or to a status that does not compete
     * @param  array<int, int>|null  $table  Points in tenths keyed by rank, the 10, 8, 6, 4, 2 table when null
     * @param  array<int, int|EntryStatus>  $previous  Placements of the version published before a correction
     * @param  array<int, int>|null  $departmentByEntry  Department id keyed by entry id, derived from the placements when null
     */
    public static function event(
        int $id,
        array $placements,
        ?array $table = null,
        string $name = '',
        int $categoryId = 1,
        string $categoryName = 'Sports',
        TiePolicy $tie = TiePolicy::Average,
        ForfeitPolicy $forfeit = ForfeitPolicy::CloseGap,
        ?CarbonImmutable $releasedAt = null,
        ?int $versionId = null,
        int $versionNumber = 1,
        bool $corrected = false,
        array $previous = [],
        ?array $departmentByEntry = null,
    ): StandingEventInput {
        if ($departmentByEntry === null) {
            $departmentByEntry = [];

            foreach (array_keys($placements + $previous) as $departmentId) {
                $departmentByEntry[self::entryId($id, $departmentId)] = $departmentId;
            }
        }

        return new StandingEventInput(
            eventId: $id,
            eventName: $name === '' ? 'Event '.$id : $name,
            categoryId: $categoryId,
            categoryName: $categoryName,
            tiePolicy: $tie,
            forfeitPolicy: $forfeit,
            tenthsByRank: $table ?? self::points(10, 8, 6, 4, 2),
            departmentByEntry: $departmentByEntry,
            versionId: $versionId ?? $id * 10,
            versionNumber: $versionNumber,
            corrected: $corrected,
            releasedAt: $releasedAt,
            entries: self::entries($id, $placements),
            previousEntries: self::entries($id, $previous),
        );
    }

    public static function entryId(int $eventId, int $departmentId): int
    {
        return $eventId * 1000 + $departmentId;
    }

    /**
     * @param  array<int, int|EntryStatus>  $placements
     * @return array<int, EntryResultData>
     */
    public static function entries(int $eventId, array $placements): array
    {
        $entries = [];

        foreach ($placements as $departmentId => $placement) {
            $entries[] = $placement instanceof EntryStatus
                ? new EntryResultData(self::entryId($eventId, $departmentId), $placement, null)
                : new EntryResultData(self::entryId($eventId, $departmentId), EntryStatus::Competing, $placement);
        }

        return $entries;
    }

    /**
     * @param  array<int, StandingEventInput>  $events
     * @param  array<int, TieBreakRuleData>|null  $rules
     * @param  array<int, TieDecisionInput>  $decisions
     * @param  array<int, StandingDepartmentInput>|null  $departments
     */
    public static function input(
        array $events,
        ?array $rules = null,
        array $decisions = [],
        StandingView $view = StandingView::Official,
        ?array $departments = null,
        ?OverallScoringData $scoring = null,
    ): ComputeStandingsInput {
        return new ComputeStandingsInput(
            $view,
            $departments ?? self::departments(),
            $events,
            $rules ?? self::rules(TieRuleType::TotalPoints),
            $decisions,
            $scoring ?? OverallScoringData::accumulated(),
        );
    }

    /**
     * @param  array<int, array{0: string, 1: int}>  $weights  Category name and weight in hundredths of a percent keyed by category id
     */
    public static function percentage(array $weights): OverallScoringData
    {
        $data = [];

        foreach ($weights as $categoryId => [$name, $hundredths]) {
            $data[] = new CategoryWeightData($categoryId, $name, $hundredths);
        }

        return new OverallScoringData(OverallScoringMethod::Percentage, $data);
    }

    /**
     * @param  TieRuleType|array{0: TieRuleType, 1: int}  ...$specs  A rule type, or a pair of a type and the event or category id it takes
     * @return array<int, TieBreakRuleData>
     */
    public static function rules(TieRuleType|array ...$specs): array
    {
        $rules = [];

        foreach (array_values($specs) as $index => $spec) {
            $type = $spec instanceof TieRuleType ? $spec : $spec[0];
            $parameter = $spec instanceof TieRuleType ? null : $spec[1];

            $rules[] = new TieBreakRuleData(
                position: $index + 1,
                type: $type,
                parameterEventId: $type->needsEvent() ? $parameter : null,
                parameterCategoryId: $type->needsCategory() ? $parameter : null,
            );
        }

        return $rules;
    }

    /**
     * @return list<array{department_id: int}> The state the decided-order repeater of the tie decision form holds
     */
    public static function orderItems(int ...$departmentIds): array
    {
        return array_map(static fn (int $departmentId): array => ['department_id' => $departmentId], array_values($departmentIds));
    }

    /**
     * @param  array<int, int>  $departmentIds
     * @param  array<int, int>  $decidedOrder
     */
    public static function decision(int $id, array $departmentIds, array $decidedOrder): TieDecisionInput
    {
        return new TieDecisionInput($id, $departmentIds, $decidedOrder);
    }

    /**
     * @param  array<int, StandingEventInput>  $events
     * @param  array<int, TieBreakRuleData>|null  $rules
     * @param  array<int, TieDecisionInput>  $decisions
     */
    public static function compute(array $events, ?array $rules = null, array $decisions = [], StandingView $view = StandingView::Official, ?OverallScoringData $scoring = null): ComputeStandingsResult
    {
        return self::engine()->execute(self::input($events, $rules, $decisions, $view, scoring: $scoring));
    }

    /**
     * @return array<string, int|null> Overall score in hundredths of a percent keyed by department code
     */
    public static function scores(ComputeStandingsResult $result): array
    {
        $scores = [];

        foreach ($result->rows as $row) {
            $scores[$row->departmentCode] = $row->scoreHundredths;
        }

        return $scores;
    }

    /**
     * @return array{rank: int, points: int, gold: int, silver: int, bronze: int, events: int, forfeits: int, tied: bool}
     */
    public static function expect(
        int $rank,
        int $points,
        int $gold = 0,
        int $silver = 0,
        int $bronze = 0,
        int $events = 0,
        int $forfeits = 0,
        bool $tied = false,
    ): array {
        return [
            'rank' => $rank,
            'points' => $points,
            'gold' => $gold,
            'silver' => $silver,
            'bronze' => $bronze,
            'events' => $events,
            'forfeits' => $forfeits,
            'tied' => $tied,
        ];
    }

    /**
     * @return array<string, array{rank: int, points: int, gold: int, silver: int, bronze: int, events: int, forfeits: int, tied: bool}>
     */
    public static function summary(ComputeStandingsResult $result): array
    {
        return self::summaryOf($result->rows);
    }

    /**
     * @param  array<int, StandingRowData>  $rows
     * @return array<string, array{rank: int, points: int, gold: int, silver: int, bronze: int, events: int, forfeits: int, tied: bool}>
     */
    public static function summaryOf(array $rows): array
    {
        $summary = [];

        foreach ($rows as $row) {
            $summary[$row->departmentCode] = self::expect(
                $row->rank,
                $row->totalPointsTenths,
                $row->gold,
                $row->silver,
                $row->bronze,
                $row->eventsCounted,
                $row->forfeitCount,
                $row->tied,
            );
        }

        return $summary;
    }

    /**
     * @return list<string>
     */
    public static function order(ComputeStandingsResult $result): array
    {
        return array_values(array_map(static fn (StandingRowData $row): string => $row->departmentCode, $result->rows));
    }

    /**
     * @return array<string, int>
     */
    public static function ranks(ComputeStandingsResult $result): array
    {
        $ranks = [];

        foreach ($result->rows as $row) {
            $ranks[$row->departmentCode] = $row->rank;
        }

        return $ranks;
    }

    /**
     * @return array<string, int>
     */
    public static function totals(ComputeStandingsResult $result): array
    {
        $totals = [];

        foreach ($result->rows as $row) {
            $totals[$row->departmentCode] = $row->totalPointsTenths;
        }

        return $totals;
    }

    /**
     * @return list<string>
     */
    public static function tied(ComputeStandingsResult $result): array
    {
        $codes = [];

        foreach ($result->rows as $row) {
            if ($row->tied) {
                $codes[] = $row->departmentCode;
            }
        }

        return $codes;
    }

    public static function row(ComputeStandingsResult $result, string $code): StandingRowData
    {
        foreach ($result->rows as $row) {
            if ($row->departmentCode === $code) {
                return $row;
            }
        }

        throw new LogicException("No row for {$code}.");
    }
}
