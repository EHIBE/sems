<?php

declare(strict_types=1);

namespace App\Features\Scoring\Support;

use App\Features\Scoring\DTOs\BracketPlanData;
use App\Features\Scoring\DTOs\PlannedMatchData;
use App\Features\Scoring\DTOs\PlannedSideData;
use App\Features\Scoring\Enums\BracketSide;
use App\Features\Scoring\Enums\SideOutcome;
use App\Features\Scoring\Exceptions\InvalidBracketException;
use Closure;

final class BracketDraft
{
    /**
     * @var list<array{bracket: BracketSide, round: int, position: int, stage: int, conditional: bool, first: PlannedSideData, second: PlannedSideData}>
     */
    private array $drafts = [];

    /**
     * @param  list<int>  $seeding
     */
    public static function assertSeeding(array $seeding): void
    {
        $count = count($seeding);

        if ($count < InvalidBracketException::MIN_ENTRIES || $count > InvalidBracketException::MAX_ENTRIES) {
            throw InvalidBracketException::entryCount($count);
        }

        if (count(array_unique($seeding)) !== $count) {
            throw InvalidBracketException::seedingNotEntries();
        }
    }

    /**
     * @return list<int> The seed in each slot of a bracket of this size, so seeds 1 and 2 meet only in the final
     */
    public static function seedSlots(int $size): array
    {
        $slots = [1];

        while (count($slots) < $size) {
            $next = [];
            $mirror = count($slots) * 2 + 1;

            foreach ($slots as $seed) {
                $next[] = $seed;
                $next[] = $mirror - $seed;
            }

            $slots = $next;
        }

        return $slots;
    }

    public static function bracketSize(int $count): int
    {
        $size = 1;

        while ($size < $count) {
            $size *= 2;
        }

        return $size;
    }

    /**
     * @return array{0: PlannedSideData|null, 1: PlannedSideData|null} The winner and the loser that go on; a bye passes its team on and has no loser
     */
    public function play(BracketSide $bracket, int $round, int $position, int $stage, ?PlannedSideData $first, ?PlannedSideData $second, bool $isConditional = false): array
    {
        if (! $first instanceof PlannedSideData || ! $second instanceof PlannedSideData) {
            return [$first ?? $second, null];
        }

        $this->drafts[] = ['bracket' => $bracket, 'round' => $round, 'position' => $position, 'stage' => $stage, 'conditional' => $isConditional, 'first' => $first, 'second' => $second];
        $key = count($this->drafts);

        return [PlannedSideData::source($key, SideOutcome::Winner), PlannedSideData::source($key, SideOutcome::Loser)];
    }

    /**
     * @param  list<int>  $seeding
     * @param  Closure(int): int  $stage
     * @return array{champion: PlannedSideData|null, losers: list<list<PlannedSideData|null>>, rounds: int}
     */
    public function winnersBracket(array $seeding, BracketSide $bracket, Closure $stage): array
    {
        $size = self::bracketSize(count($seeding));
        $feeds = array_map(
            static fn (int $seed): ?PlannedSideData => isset($seeding[$seed - 1]) ? PlannedSideData::entry($seeding[$seed - 1]) : null,
            self::seedSlots($size),
        );
        $losers = [];
        $round = 0;

        while (count($feeds) > 1) {
            $round++;
            $next = [];
            $roundLosers = [];
            $counter = count($feeds);

            for ($index = 0; $index < $counter; $index += 2) {
                [$next[], $roundLosers[]] = $this->play($bracket, $round, intdiv($index, 2) + 1, $stage($round), $feeds[$index], $feeds[$index + 1]);
            }

            $feeds = $next;
            $losers[] = $roundLosers;
        }

        return ['champion' => $feeds[0], 'losers' => $losers, 'rounds' => $round];
    }

    /**
     * @param  Closure(BracketSide, int, int, int): string  $name  The match name from its bracket, round, number within the round and match count of the round
     */
    public function plan(Closure $name): BracketPlanData
    {
        $order = array_keys($this->drafts);
        usort($order, fn (int $left, int $right): int => $this->playKey($this->drafts[$left]) <=> $this->playKey($this->drafts[$right]));

        $keys = [];
        $counts = [];
        $numbers = [];

        foreach ($order as $playOrder => $index) {
            $keys[$index + 1] = $playOrder + 1;
        }

        foreach ($this->drafts as $index => $draft) {
            $group = $draft['bracket']->value.':'.$draft['round'];
            $counts[$group] = ($counts[$group] ?? 0) + 1;
            $numbers[$index] = $counts[$group];
        }

        $matches = [];

        foreach ($order as $index) {
            $draft = $this->drafts[$index];
            $group = $draft['bracket']->value.':'.$draft['round'];
            $matches[] = new PlannedMatchData(
                key: $keys[$index + 1],
                name: $name($draft['bracket'], $draft['round'], $numbers[$index], $counts[$group]),
                bracket: $draft['bracket'],
                bracketRound: $draft['round'],
                bracketPosition: $draft['position'],
                isConditional: $draft['conditional'],
                first: $this->rekeyed($draft['first'], $keys),
                second: $this->rekeyed($draft['second'], $keys),
            );
        }

        return new BracketPlanData($matches);
    }

    /**
     * @param  array{stage: int, position: int, first: PlannedSideData, second: PlannedSideData}  $draft
     * @return array{int, int, int} Stage, then games with both sides known before games waiting on a result, then position
     */
    private function playKey(array $draft): array
    {
        $waiting = $draft['first']->sourceKey !== null || $draft['second']->sourceKey !== null;

        return [$draft['stage'], $waiting ? 1 : 0, $draft['position']];
    }

    /**
     * @param  array<int, int>  $keys
     */
    private function rekeyed(PlannedSideData $side, array $keys): PlannedSideData
    {
        return $side->sourceKey === null ? $side : $side->withSourceKey($keys[$side->sourceKey]);
    }
}
