<?php

declare(strict_types=1);

namespace App\Features\Scoring\Tests\Support;

use App\Features\Scoring\DTOs\BracketPlanData;
use App\Features\Scoring\DTOs\PlannedMatchData;
use App\Features\Scoring\DTOs\PlannedSideData;
use App\Features\Scoring\Enums\SideOutcome;
use Closure;
use RuntimeException;

final class BracketPlayout
{
    /**
     * @var array<int, array{first: int, winner: int, loser: int}>
     */
    public array $decided = [];

    /**
     * @var array<int, int>
     */
    public array $losses = [];

    /**
     * @var array<int, int>
     */
    public array $wins = [];

    /**
     * @var list<int>
     */
    public array $skipped = [];

    /**
     * @param  Closure(int, int): int  $winner  Picks the winning entry of two
     */
    public static function play(BracketPlanData $plan, Closure $winner): self
    {
        $playout = new self;

        foreach ($plan->matches as $match) {
            $playout->playMatch($match, $winner);
        }

        return $playout;
    }

    public function played(): int
    {
        return count($this->decided);
    }

    /**
     * @param  Closure(int, int): int  $winner
     */
    private function playMatch(PlannedMatchData $match, Closure $winner): void
    {
        if ($match->isConditional && ! $this->resetIsNeeded($match)) {
            $this->skipped[] = $match->key;

            return;
        }

        $first = $this->team($match->first);
        $second = $this->team($match->second);

        if ($first === $second) {
            throw new RuntimeException("Match {$match->key} puts one team on both sides.");
        }

        $won = $winner($first, $second);
        $lost = $won === $first ? $second : $first;
        $this->decided[$match->key] = ['first' => $first, 'winner' => $won, 'loser' => $lost];
        $this->wins[$won] = ($this->wins[$won] ?? 0) + 1;
        $this->losses[$lost] = ($this->losses[$lost] ?? 0) + 1;
    }

    private function resetIsNeeded(PlannedMatchData $reset): bool
    {
        $grandFinal = $this->decided[$reset->first->sourceKey ?? 0] ?? throw new RuntimeException('The reset is played before the grand final.');

        return $grandFinal['winner'] !== $grandFinal['first'];
    }

    private function team(PlannedSideData $side): int
    {
        if ($side->entryId !== null) {
            return $side->entryId;
        }

        $decided = $this->decided[$side->sourceKey ?? 0] ?? throw new RuntimeException("Source {$side->sourceKey} is not played before it is used.");

        return $side->sourceOutcome === SideOutcome::Winner ? $decided['winner'] : $decided['loser'];
    }
}
