<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Features\Judging\Enums\JudgeMethod;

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
    ) {}

    /**
     * @param  array{name: string, category: string, scored: bool, outcome: DemoOutcome, sessions?: list<array{int, string, string|null, string|null, string|null}>, tier?: string, ranks?: array<string, int>, forfeit?: string, judging?: array{panel: string, method: JudgeMethod, judges: int, criteria: string}, rounds?: list<array{name: string, session: array{int, string, string|null, string}, judged?: bool, ranks?: array<string, int>, cumulative?: bool, matches?: list<array{string, int|float, string, int|float}>, scores?: array<string, int|float>, note?: string}>}  $row
     */
    public static function fromRow(int $index, array $row): self
    {
        $sessions = [];

        foreach ($row['sessions'] ?? [] as [$day, $startsAt, $endsAt, $venue, $label]) {
            $sessions[] = new DemoSessionSpec($day, $startsAt, $endsAt, $venue, $label);
        }

        $ranks = $row['ranks'] ?? [];
        $rounds = [];
        $wins = [];

        foreach ($row['rounds'] ?? [] as $offset => $roundRow) {
            $round = DemoRoundSpec::fromRow($row['name'], $offset + 1, $roundRow, $ranks, $wins);
            $wins = ($roundRow['cumulative'] ?? false) ? $round->winsAfter($wins) : $wins;
            $rounds[] = $round;
            array_push($sessions, ...($round->games === [] ? [$round->session] : $round->games));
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
        );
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

        foreach ($this->sessions as $session) {
            $day = max($day, $session->day);
        }

        return $day;
    }

    public function lastSession(): DemoSessionSpec
    {
        $last = $this->sessions[0];

        foreach ($this->sessions as $session) {
            if ([$session->day, $session->startsAt] > [$last->day, $last->startsAt]) {
                $last = $session;
            }
        }

        return $last;
    }
}
