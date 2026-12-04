<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Features\Events\DTOs\MatchSettingsData;
use App\Features\Events\Enums\PeriodWinnerRule;
use App\Features\Events\Enums\SideLabels;
use App\Features\Events\Support\SegmentRules;
use App\Features\Judging\Enums\JudgeMethod;
use RuntimeException;

/**
 * @phpstan-import-type BracketRow from DemoBracketSpec
 */
final readonly class DemoEventSpec
{
    /**
     * @param  list<DemoSessionSpec>  $sessions
     * @param  array<string, int>  $ranks
     * @param  list<DemoRoundSpec>  $rounds
     * @param  list<int>  $pointsTenths
     * @param  list<array{name: string, weightHundredths: int}>  $criteria
     */
    public function __construct(
        public int $index,
        public string $name,
        public string $category,
        public bool $isScored,
        public DemoOutcome $outcome,
        public array $sessions,
        public array $ranks,
        public ?string $forfeit,
        public array $rounds,
        public array $pointsTenths,
        public ?string $panel,
        public JudgeMethod $method,
        public int $judgeCount,
        public array $criteria,
        public ?DemoBracketSpec $bracket = null,
        public bool $isPageant = false,
        public ?string $pageantName = null,
        public int $weightHundredths = 0,
        public bool $isOpenToPublic = true,
        public MatchSettingsData $match = new MatchSettingsData,
        public bool $isOnePlacePerCollege = false,
    ) {}

    /**
     * @param  array<string, array<string, int>>  $played  The final ranking of each segment already judged, keyed by segment label
     * @return list<self> The ten segments of the pageant, in order
     */
    public static function segments(self $pageant, string $panel, array $played, int $firstIndex): array
    {
        $segments = [];

        foreach (DemoScenario::SEGMENTS as $offset => $row) {
            [$day, $startsAt, $endsAt, $venue] = $row['session'];
            $ranks = $played[$row['label']] ?? $pageant->ranks;
            $round = new DemoRoundSpec($row['label'], 1, new DemoSessionSpec($day, $startsAt, $endsAt, $venue, $row['label']), true, $ranks, [], null);

            $segments[] = new self(
                $firstIndex + $offset,
                $pageant->name.SegmentRules::NAME_SEPARATOR.$row['label'],
                $pageant->category,
                true,
                isset($played[$row['label']]) ? DemoOutcome::SegmentApproved : DemoOutcome::Scheduled,
                [],
                $ranks,
                null,
                [$round],
                [],
                $panel,
                JudgeMethod::Average,
                $row['judges'],
                DemoScenario::CRITERIA[$row['criteria']],
                null,
                false,
                $pageant->name,
                $row['weight'],
                $row['open'],
            );
        }

        return $segments;
    }

    /**
     * @param  array{name: string, category: string, scored: bool, outcome: DemoOutcome, sessions?: list<array{int, string, string|null, string|null, string|null}>, tier?: string, ranks?: array<string, int>, forfeit?: string, bracket?: BracketRow, pageant?: array{panel: string, played: array<string, array<string, int>>}, judging?: array{panel: string, method: JudgeMethod, judges: int, criteria: string}, rounds?:list<array{name: string, session: array{int, string, string|null, string}, judged?: bool, ranks?: array<string, int>, cumulative?: bool, matches?: list<array{string, int|float, string, int|float}>, scores?: array<string, int|float>, note?: string}>, match?: array{hasGrandFinalReset?: bool, periodCount?: int, finalPeriodCount?: int, periodLabel?: string, extraPeriodLabel?: string, periodWinnerRule?: PeriodWinnerRule, sideLabels?: SideLabels}, one_place_per_college?: bool}  $row
     */
    public static function fromRow(int $index, array $row): self
    {
        $sessions = [];

        foreach ($row['sessions'] ?? [] as [$day, $startsAt, $endsAt, $venue, $label]) {
            $sessions[] = new DemoSessionSpec($day, $startsAt, $endsAt, $venue, $label);
        }

        $ranks = $row['ranks'] ?? [];
        $match = new MatchSettingsData(...$row['match'] ?? []);
        $bracket = isset($row['bracket']) ? DemoBracketSpec::fromRow($row['name'], $row['bracket'], $match->hasGrandFinalReset) : null;
        $rounds = $bracket instanceof DemoBracketSpec ? $bracket->rounds : [];
        $lastPlayoff = [];

        foreach ($row['rounds'] ?? [] as $roundRow) {
            $played = DemoRoundSpec::fromRow($row['name'], count($rounds) + 1, $roundRow, $ranks, $lastPlayoff);

            foreach ($played as $round) {
                $lastPlayoff = ($roundRow['cumulative'] ?? false) ? $lastPlayoff : $round->afterPlayoff($lastPlayoff);
                $rounds[] = $round;
            }
        }

        $judging = $row['judging'] ?? null;

        return new self(
            $index,
            $row['name'],
            $row['category'],
            $row['scored'],
            $row['outcome'],
            $sessions,
            $ranks,
            $row['forfeit'] ?? null,
            $rounds,
            isset($row['tier']) ? DemoScenario::TIERS[$row['tier']] : [],
            $judging['panel'] ?? null,
            $judging['method'] ?? JudgeMethod::Unset,
            $judging['judges'] ?? 0,
            $judging === null ? [] : DemoScenario::CRITERIA[$judging['criteria']],
            $bracket,
            isset($row['pageant']),
            match: $match,
            isOnePlacePerCollege: $row['one_place_per_college'] ?? false,
        );
    }

    public function isSegment(): bool
    {
        return $this->pageantName !== null;
    }

    public function isGenerated(): bool
    {
        return $this->bracket instanceof DemoBracketSpec;
    }

    public function isJudged(): bool
    {
        return $this->panel !== null;
    }

    /**
     * @return DemoRoundSpec|null The last judged round, whose tabulation is the final ranking of the event
     */
    public function finalJudgedRound(): ?DemoRoundSpec
    {
        $final = null;

        foreach ($this->rounds as $round) {
            $final = $round->isJudged ? $round : $final;
        }

        return $final;
    }

    public function finalDay(): int
    {
        $day = 0;

        foreach ($this->slots() as $slot) {
            $day = max($day, $slot->day);
        }

        return $day;
    }

    public function lastSession(): DemoSessionSpec
    {
        $slots = $this->slots();
        $last = $slots[0] ?? throw new RuntimeException('The demo event '.$this->name.' has no session or round.');

        foreach ($slots as $slot) {
            if ([$slot->day, $slot->startsAt] > [$last->day, $last->startsAt]) {
                $last = $slot;
            }
        }

        return $last;
    }

    /**
     * @return list<DemoSessionSpec> The sessions of the event and the slot of each of its rounds
     */
    public function slots(): array
    {
        return [...$this->sessions, ...array_map(static fn (DemoRoundSpec $round): DemoSessionSpec => $round->session, $this->rounds)];
    }
}
