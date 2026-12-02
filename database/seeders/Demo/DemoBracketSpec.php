<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Features\Events\Enums\CompetitionFormat;
use App\Features\Scoring\Actions\Engines\PlanDoubleElimination;
use App\Features\Scoring\Actions\Engines\PlanRoundRobin;
use App\Features\Scoring\Actions\Engines\PlanRoundRobinFinal;
use App\Features\Scoring\Actions\Engines\PlanSingleElimination;
use App\Features\Scoring\DTOs\BracketPlanInput;
use App\Features\Scoring\DTOs\PlannedSideData;
use App\Features\Scoring\Enums\SideOutcome;
use App\Features\Scoring\Support\BracketPlanners;
use RuntimeException;

/**
 * @phpstan-type MatchRow array{0: array{int, string, string|null, string}, 1: array{0: int<0, 2>, 1: int|float|null, 2: int|float|null}, 2?: bool}
 * @phpstan-type BracketRow array{format: CompetitionFormat, seeding: list<string>, third?: bool, matches: list<MatchRow>}
 */
final readonly class DemoBracketSpec
{
    /**
     * @param  list<string>  $seeding  Team codes, seed 1 first
     * @param  list<DemoRoundSpec>  $rounds  The matches the planner makes, in play order
     */
    public function __construct(
        public CompetitionFormat $format,
        public array $seeding,
        public bool $withThirdPlace,
        public array $rounds,
    ) {}

    /**
     * @param  BracketRow  $row  The result and the slot of each match in play order, with whether it is left awaiting approval today
     */
    public static function fromRow(string $event, array $row): self
    {
        $seeding = $row['seeding'];
        $withThirdPlace = $row['third'] ?? false;
        $planner = new BracketPlanners(new PlanRoundRobin, new PlanSingleElimination, new PlanDoubleElimination, new PlanRoundRobinFinal(new PlanRoundRobin))->for($row['format']) ?? throw new RuntimeException('The demo event '.$event.' has no bracket format.');
        $plan = $planner->execute(new BracketPlanInput(array_map(static fn (int $index): int => $index + 1, array_keys($seeding)), $withThirdPlace));

        if (count($plan->matches) !== count($row['matches'])) {
            throw new RuntimeException('The demo bracket of '.$event.' plans '.count($plan->matches).' matches, not '.count($row['matches']).'.');
        }

        $decided = [];
        $rounds = [];

        foreach ($plan->matches as $index => $match) {
            [$slot, $result] = $row['matches'][$index];
            [$day, $startsAt, $endsAt, $venue] = $slot;
            [$winnerSide, $homeScore, $awayScore] = $result;
            $home = self::team($match->first, $seeding, $decided, $event);
            $away = self::team($match->second, $seeding, $decided, $event);

            if ($winnerSide === 0 && $match->bracket->isElimination()) {
                throw new RuntimeException('The demo match '.$match->name.' of '.$event.' is an elimination match and cannot be drawn.');
            }

            $decided[$match->key] = ['winner' => [$home, $away][max($winnerSide, 1) - 1], 'loser' => [$away, $home][max($winnerSide, 1) - 1]];
            $rounds[] = DemoRoundSpec::bracketMatch(
                $match->name,
                $match->key,
                new DemoSessionSpec($day, $startsAt, $endsAt, $venue, $match->name),
                $home,
                $away,
                $winnerSide,
                $homeScore,
                $awayScore,
                [self::side($match->first, $seeding), self::side($match->second, $seeding)],
                $row['matches'][$index][2] ?? false,
            );
        }

        return new self($row['format'], $seeding, $withThirdPlace, $rounds);
    }

    /**
     * @param  list<string>  $seeding
     * @param  array<int, array{winner: string, loser: string}>  $decided
     */
    private static function team(PlannedSideData $side, array $seeding, array $decided, string $event): string
    {
        if ($side->sourceKey === null || ! $side->sourceOutcome instanceof SideOutcome) {
            return $seeding[($side->entryId ?? 0) - 1] ?? throw new RuntimeException('The demo bracket of '.$event.' names a seed with no team.');
        }

        return $decided[$side->sourceKey][$side->sourceOutcome->value] ?? throw new RuntimeException('The demo bracket of '.$event.' takes a team from a match that is not played yet.');
    }

    /**
     * @param  list<string>  $seeding
     * @return array{0: 'entry'|'winner'|'loser', 1: string|int}
     */
    private static function side(PlannedSideData $side, array $seeding): array
    {
        if ($side->sourceKey === null || ! $side->sourceOutcome instanceof SideOutcome) {
            return ['entry', $seeding[($side->entryId ?? 0) - 1] ?? throw new RuntimeException('The demo bracket names a seed with no team.')];
        }

        return [$side->sourceOutcome->value, $side->sourceKey];
    }
}
