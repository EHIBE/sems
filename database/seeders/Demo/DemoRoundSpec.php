<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use RuntimeException;

final readonly class DemoRoundSpec
{
    private const int GAME_MINUTES = 60;

    /**
     * @param  array<string, int>  $ranks
     * @param  array<string, int>  $rawScores  Raw scores in thousandths, keyed by team code
     * @param  list<array{0: 'entry'|'winner'|'loser', 1: string|int}>  $sides  The two sides of a match: a team code, or the winner or loser of the round with that sequence; empty for a ranked round
     * @param  string|null  $absent  The team of a generated match that did not play, so the other team wins by walkover
     * @param  bool  $isAwaiting  Whether a generated match played today is left awaiting approval
     */
    public function __construct(
        public string $name,
        public int $sequence,
        public DemoSessionSpec $session,
        public bool $isJudged,
        public array $ranks,
        public array $rawScores,
        public ?string $remarks,
        public array $sides = [],
        public ?string $absent = null,
        public bool $isAwaiting = false,
    ) {}

    /**
     * @param  list<array{0: 'entry'|'winner'|'loser', 1: string|int}>  $sides
     * @param  int<0, 2>  $winnerSide  The side that won, 1 or 2, or 0 for a draw
     */
    public static function bracketMatch(string $name, int $sequence, DemoSessionSpec $session, string $home, string $away, int $winnerSide, int|float|null $homeScore, int|float|null $awayScore, array $sides, bool $isAwaiting): self
    {
        if ($homeScore === null || $awayScore === null) {
            [$winner, $absent] = match ($winnerSide) {
                1 => [$home, $away],
                2 => [$away, $home],
                default => throw new RuntimeException('The demo match '.$name.' is a walkover with no winner.'),
            };

            return new self($name, $sequence, $session, false, [$winner => 1], [], $name.': '.$absent.' did not play, '.$winner.' wins by walkover.', $sides, $absent, $isAwaiting);
        }

        $scored = match ($homeScore <=> $awayScore) {
            0 => 0,
            1 => 1,
            default => 2,
        };

        if ($scored !== $winnerSide) {
            throw new RuntimeException('The demo match '.$name.' has scores that do not match its winner.');
        }

        $ranks = match ($winnerSide) {
            0 => [$home => 1, $away => 1],
            1 => [$home => 1, $away => 2],
            default => [$home => 2, $away => 1],
        };

        return new self($name, $sequence, $session, false, $ranks, self::thousandths([$home => $homeScore, $away => $awayScore]), $name.': '.$home.' '.$homeScore.' vs '.$away.' '.$awayScore.'.'.($winnerSide === 0 ? ' Drawn.' : ''), $sides, null, $isAwaiting);
    }

    /**
     * @param  array{name: string, session: array{int, string, string|null, string}, judged?: bool, ranks?: array<string, int>, cumulative?: bool, matches?: list<array{string, int|float, string, int|float}>, scores?: array<string, int|float>, note?: string}  $row
     * @param  array<string, int>  $finalRanks
     * @param  array<string, array{int, bool}>  $lastPlayoff  The sequence of the last playoff match of each team and whether the team won it
     * @return list<self> A ranked or judged round, or one match round per game of the row
     */
    public static function fromRow(string $event, int $sequence, array $row, array $finalRanks, array $lastPlayoff): array
    {
        [$day, $startsAt, $endsAt, $venue] = $row['session'];
        $session = new DemoSessionSpec($day, $startsAt, $endsAt, $venue, $row['name']);

        if ($row['judged'] ?? false) {
            return [new self($row['name'], $sequence, $session, true, $row['ranks'] ?? $finalRanks, [], null)];
        }

        if (isset($row['scores'])) {
            return [self::scored($event, $sequence, $row['name'], $session, $row['scores'], $finalRanks, $row['note'] ?? null)];
        }

        $matches = $row['matches'] ?? throw new RuntimeException('The demo round '.$row['name'].' of '.$event.' has no matches, scores or judges.');

        return self::matches($event, $sequence, $row['name'], $session, $matches, ($row['cumulative'] ?? false) ? [] : $lastPlayoff, $finalRanks, $row['note'] ?? null);
    }

    /**
     * @param  array<string, array{int, bool}>  $lastPlayoff
     * @return array<string, array{int, bool}>
     */
    public function afterPlayoff(array $lastPlayoff): array
    {
        if (! $this->isMatch()) {
            return $lastPlayoff;
        }

        foreach ($this->ranks as $code => $rank) {
            $lastPlayoff[$code] = [$this->sequence, $rank === 1];
        }

        return $lastPlayoff;
    }

    public function isMatch(): bool
    {
        return $this->sides !== [];
    }

    /**
     * @param  array<string, int|float>  $scores
     * @param  array<string, int>  $finalRanks
     */
    private static function scored(string $event, int $sequence, string $name, DemoSessionSpec $session, array $scores, array $finalRanks, ?string $note): self
    {
        self::assertTeams($event, $name, array_keys($scores), $finalRanks);

        return new self($name, $sequence, $session, false, self::ranked($scores), self::thousandths($scores), $note);
    }

    /**
     * @param  list<array{string, int|float, string, int|float}>  $matches
     * @param  array<string, array{int, bool}>  $lastPlayoff
     * @param  array<string, int>  $finalRanks
     * @return list<self>
     */
    private static function matches(string $event, int $sequence, string $stage, DemoSessionSpec $window, array $matches, array $lastPlayoff, array $finalRanks, ?string $note): array
    {
        $start = self::minutes($window->startsAt);
        $slot = $window->endsAt === null ? self::GAME_MINUTES : intdiv(self::minutes($window->endsAt) - $start, count($matches));
        $rounds = [];

        foreach ($matches as $index => [$home, $homeScore, $away, $awayScore]) {
            self::assertTeams($event, $stage, [$home, $away], $finalRanks, false);

            if ($homeScore === $awayScore) {
                throw new RuntimeException('The demo round '.$stage.' of '.$event.' has a drawn match.');
            }

            $number = $sequence + $index;
            $game = new DemoSessionSpec($window->day, self::clock($start + $index * $slot), self::clock($start + ($index + 1) * $slot), $window->venue, 'Round '.$number);
            $label = count($matches) === 1 ? $stage : $stage.', game '.($index + 1);

            $rounds[] = new self(
                'Round '.$number,
                $number,
                $game,
                false,
                [$home => $homeScore > $awayScore ? 1 : 2, $away => $homeScore > $awayScore ? 2 : 1],
                self::thousandths([$home => $homeScore, $away => $awayScore]),
                $label.': '.$home.' '.$homeScore.' vs '.$away.' '.$awayScore.'.'.($note === null ? '' : ' '.$note),
                [self::side($home, $lastPlayoff), self::side($away, $lastPlayoff)],
            );
        }

        return $rounds;
    }

    /**
     * @param  array<string, array{int, bool}>  $lastPlayoff
     * @return array{0: 'entry'|'winner'|'loser', 1: string|int}
     */
    private static function side(string $code, array $lastPlayoff): array
    {
        if (! isset($lastPlayoff[$code])) {
            return ['entry', $code];
        }

        [$sequence, $won] = $lastPlayoff[$code];

        return [$won ? 'winner' : 'loser', $sequence];
    }

    private static function minutes(string $time): int
    {
        [$hour, $minute] = array_map(intval(...), explode(':', $time));

        return $hour * 60 + $minute;
    }

    private static function clock(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    /**
     * @param  list<string>  $codes
     * @param  array<string, int>  $finalRanks
     */
    private static function assertTeams(string $event, string $round, array $codes, array $finalRanks, bool $isComplete = true): void
    {
        $unknown = array_diff($codes, array_keys($finalRanks));
        $missing = $isComplete ? array_diff(array_keys($finalRanks), $codes) : [];

        if ($unknown !== [] || $missing !== []) {
            throw new RuntimeException('The demo round '.$round.' of '.$event.' does not cover the teams of the event.');
        }
    }

    /**
     * @param  array<string, int|float>  $points
     * @return array<string, int> Competition ranking, the highest points first
     */
    private static function ranked(array $points): array
    {
        arsort($points);
        $ranks = [];

        foreach ($points as $code => $value) {
            $ranks[$code] = 1 + count(array_filter($points, static fn (int|float $other): bool => $other > $value));
        }

        return $ranks;
    }

    /**
     * @param  array<string, int|float>  $values
     * @return array<string, int>
     */
    private static function thousandths(array $values): array
    {
        return array_map(static fn (int|float $value): int => (int) round($value * 1000), $values);
    }
}
