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
     * @param  list<DemoSessionSpec>  $games  One session per head-to-head game, inside the round's session, empty for a round without matches
     */
    public function __construct(
        public string $name,
        public int $sequence,
        public DemoSessionSpec $session,
        public bool $isJudged,
        public array $ranks,
        public array $rawScores,
        public ?string $remarks,
        public array $games = [],
    ) {}

    /**
     * @param  array{name: string, session: array{int, string, string|null, string}, judged?: bool, ranks?: array<string, int>, cumulative?: bool, matches?: list<array{string, int|float, string, int|float}>, scores?: array<string, int|float>, note?: string}  $row
     * @param  array<string, int>  $finalRanks
     * @param  array<string, int>  $wins  Wins carried over from the earlier cumulative rounds of the event
     */
    public static function fromRow(string $event, int $sequence, array $row, array $finalRanks, array $wins): self
    {
        [$day, $startsAt, $endsAt, $venue] = $row['session'];
        $session = new DemoSessionSpec($day, $startsAt, $endsAt, $venue, $row['name']);

        if ($row['judged'] ?? false) {
            return new self($row['name'], $sequence, $session, true, $row['ranks'] ?? $finalRanks, [], null);
        }

        if (isset($row['scores'])) {
            return self::scored($event, $sequence, $row['name'], $session, $row['scores'], $finalRanks, $row['note'] ?? null);
        }

        $matches = $row['matches'] ?? throw new RuntimeException('The demo round '.$row['name'].' of '.$event.' has no matches, scores or judges.');

        return self::played($event, $sequence, $row['name'], $session, $matches, $row['cumulative'] ?? false, $finalRanks, $wins, $row['note'] ?? null);
    }

    /**
     * @param  array<string, int>  $wins
     * @return array<string, int>
     */
    public function winsAfter(array $wins): array
    {
        foreach ($this->rawScores as $code => $thousandths) {
            $wins[$code] = intdiv($thousandths, 1000);
        }

        return $wins;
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
     * @param  array<string, int>  $finalRanks
     * @param  array<string, int>  $wins
     */
    private static function played(string $event, int $sequence, string $name, DemoSessionSpec $session, array $matches, bool $isCumulative, array $finalRanks, array $wins, ?string $note): self
    {
        $standing = $isCumulative ? $wins + array_fill_keys(array_keys($finalRanks), 0) : array_fill_keys(array_keys($finalRanks), 0);
        $raw = [];
        $pairings = [];

        foreach ($matches as [$home, $homeScore, $away, $awayScore]) {
            self::assertTeams($event, $name, [$home, $away], $finalRanks, false);

            if ($homeScore === $awayScore) {
                throw new RuntimeException('The demo round '.$name.' of '.$event.' has a drawn match.');
            }

            $winner = $homeScore > $awayScore ? $home : $away;
            $standing[$winner] += $isCumulative ? 1 : 2;
            $standing[$homeScore > $awayScore ? $away : $home] += $isCumulative ? 0 : 1;
            $raw[$home] = $homeScore;
            $raw[$away] = $awayScore;
            $pairings[] = $home.' '.$homeScore.' vs '.$away.' '.$awayScore;
        }

        $byes = $isCumulative ? array_diff(array_keys($finalRanks), array_keys($raw)) : [];
        $remarks = $name.': '.implode(', ', $pairings).($byes === [] ? '' : ', bye '.implode(' and ', $byes)).'.'.($note === null ? '' : ' '.$note);

        return new self($name, $sequence, $session, false, self::ranked($standing), self::thousandths($isCumulative ? $standing : $raw), $remarks, self::games($name, $session, $matches));
    }

    /**
     * @param  list<array{string, int|float, string, int|float}>  $matches
     * @return list<DemoSessionSpec>
     */
    private static function games(string $name, DemoSessionSpec $round, array $matches): array
    {
        $start = self::minutes($round->startsAt);
        $slot = $round->endsAt === null ? self::GAME_MINUTES : intdiv(self::minutes($round->endsAt) - $start, count($matches));
        $games = [];

        foreach ($matches as $index => [$home, , $away]) {
            $label = count($matches) === 1 ? $name : $name.' · Game '.($index + 1);
            $games[] = new DemoSessionSpec($round->day, self::clock($start + $index * $slot), self::clock($start + ($index + 1) * $slot), $round->venue, $label, [$home, $away]);
        }

        return $games;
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
