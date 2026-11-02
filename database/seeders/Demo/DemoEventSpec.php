<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

final readonly class DemoEventSpec
{
    /**
     * @param  list<DemoSessionSpec>  $sessions
     * @param  array<string, int>  $ranks
     * @param  list<DemoRoundSpec>  $rounds
     */
    public function __construct(
        public int $index,
        public string $name,
        public string $category,
        public bool $isScored,
        public bool $isJudged,
        public DemoOutcome $outcome,
        public array $sessions,
        public array $ranks,
        public ?string $forfeit,
        public array $rounds,
    ) {}

    /**
     * @param  array{name: string, category: string, scored: bool, judged: bool, outcome: DemoOutcome, sessions: list<array{int, string, string|null, string|null, string|null}>, ranks?: array<string, int>, forfeit?: string, rounds?: list<array{name: string, day: int, ranks: array<string, int>|null}>}  $row
     */
    public static function fromRow(int $index, array $row): self
    {
        $sessions = [];

        foreach ($row['sessions'] as [$day, $startsAt, $endsAt, $venue, $label]) {
            $sessions[] = new DemoSessionSpec($day, $startsAt, $endsAt, $venue, $label);
        }

        $rounds = [];

        foreach ($row['rounds'] ?? [] as $sequence => $round) {
            $rounds[] = new DemoRoundSpec($round['name'], $sequence + 1, $round['day'], $round['ranks']);
        }

        return new self(
            $index,
            $row['name'],
            $row['category'],
            $row['scored'],
            $row['judged'],
            $row['outcome'],
            $sessions,
            $row['ranks'] ?? [],
            $row['forfeit'] ?? null,
            $rounds,
        );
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
