<?php

declare(strict_types=1);

namespace App\Features\Scoring\Actions\Engines;

use App\Features\Scoring\DTOs\BracketMatchViewData;
use App\Features\Scoring\DTOs\BracketSideViewData;
use App\Features\Scoring\DTOs\BracketTeamViewData;
use App\Features\Scoring\DTOs\BracketViewData;
use App\Features\Scoring\DTOs\LeagueRowData;
use App\Features\Scoring\DTOs\MatchResultData;
use App\Features\Scoring\DTOs\ResolveBracketInput;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\DTOs\RoundSideData;
use App\Features\Scoring\Enums\BracketSide;
use App\Features\Scoring\Enums\MatchState;
use App\Features\Scoring\Enums\SideOutcome;
use App\Features\Scoring\Enums\TeamStanding;
use App\Features\Scoring\Support\LeagueFinal;

final readonly class ResolveBracket
{
    public function __construct(
        private DeriveBracketPlacings $placings,
        private ComputeLeagueTable $league,
    ) {}

    public function execute(ResolveBracketInput $input): BracketViewData
    {
        $names = [];
        $matches = [];
        $resolved = [];
        $isWhatIf = false;

        foreach ($input->rounds as $round) {
            $names[$round->id] = $round->name;
            $match = $this->match($round, $input, $names, $resolved)->numbered(count($matches) + 1);
            $resolved[$round->id] = $match;
            $matches[] = $match;
            $isWhatIf = $isWhatIf || $match->state === MatchState::WhatIf;
        }

        $isLeague = array_any($matches, static fn (BracketMatchViewData $match): bool => $match->bracket === BracketSide::Group);
        $league = $isLeague ? $this->league->execute($matches, $input->entryIds) : [];
        $isSettled = $matches !== [] && array_all($matches, static fn (BracketMatchViewData $match): bool => $match->state->isSettled());
        $places = $isSettled ? $this->places($matches, $input->entryIds, $league) : [];

        return new BracketViewData($matches, $this->teams($matches, $input->entryIds, $places, $isLeague), $places, $league, $isWhatIf);
    }

    /**
     * @param  array<int, string>  $names
     * @param  array<int, BracketMatchViewData>  $resolved
     */
    private function match(RoundData $round, ResolveBracketInput $input, array $names, array $resolved): BracketMatchViewData
    {
        [$firstSide, $secondSide] = [$round->sides[0] ?? new RoundSideData(1, null), $round->sides[1] ?? new RoundSideData(2, null)];
        [$first, $second] = $round->bracket === BracketSide::Final && $round->sides === []
            ? $this->leagueSides(array_values($resolved), $input->entryIds)
            : [$this->side($round, $firstSide, $names, $resolved), $this->side($round, $secondSide, $names, $resolved)];
        $result = $input->results[$round->id] ?? null;

        if ($round->isConditional && $this->isResetNotNeeded($firstSide, $resolved)) {
            return $this->build($round, MatchState::NotNeeded, $first, $second);
        }

        if ($result instanceof MatchResultData) {
            return $this->decided($round, $first, $second, $result);
        }

        $pick = $input->picks[$round->id] ?? null;

        if ($first->entryId !== null && $second->entryId !== null && ($pick === 1 || $pick === 2)) {
            [$winner, $loser] = $pick === 1 ? [$first->entryId, $second->entryId] : [$second->entryId, $first->entryId];

            return $this->build($round, MatchState::WhatIf, $this->mark($first, $winner), $this->mark($second, $winner), $winner, $loser);
        }

        if (in_array($round->id, $input->awaitingApproval, true)) {
            return $this->build($round, MatchState::AwaitingApproval, $first, $second);
        }

        return $this->build($round, $first->entryId !== null && $second->entryId !== null ? MatchState::Ready : MatchState::Waiting, $first, $second);
    }

    /**
     * @param  list<BracketMatchViewData>  $played  The matches before the final
     * @param  list<int>  $entryIds
     * @return array{0: BracketSideViewData, 1: BracketSideViewData} League ranks 1 and 2 once every league match is settled and no tie leaves them open
     */
    private function leagueSides(array $played, array $entryIds): array
    {
        $league = array_filter($played, static fn (BracketMatchViewData $match): bool => $match->bracket === BracketSide::Group);
        $isComplete = $league !== [] && array_all($league, static fn (BracketMatchViewData $match): bool => in_array($match->state, [MatchState::Decided, MatchState::Drawn, MatchState::WhatIf], true));
        $finalists = $isComplete ? LeagueFinal::finalists($this->league->execute($played, $entryIds)) : [];

        if ($finalists === []) {
            $placeholder = $isComplete ? LeagueFinal::TIE_PLACEHOLDER : null;

            return [new BracketSideViewData(null, $placeholder ?? LeagueFinal::placeholder(1)), new BracketSideViewData(null, $placeholder ?? LeagueFinal::placeholder(2))];
        }

        return [new BracketSideViewData($finalists[0], LeagueFinal::placeholder(1)), new BracketSideViewData($finalists[1], LeagueFinal::placeholder(2))];
    }

    /**
     * @param  array<int, BracketMatchViewData>  $resolved
     */
    private function isResetNotNeeded(RoundSideData $firstSide, array $resolved): bool
    {
        $grandFinal = $resolved[$firstSide->sourceRoundId ?? 0] ?? null;

        if (! $grandFinal instanceof BracketMatchViewData || $grandFinal->winnerEntryId === null) {
            return false;
        }

        return $grandFinal->winnerEntryId === $grandFinal->first->entryId;
    }

    private function decided(RoundData $round, BracketSideViewData $first, BracketSideViewData $second, MatchResultData $result): BracketMatchViewData
    {
        $winner = $result->winner();
        $first = new BracketSideViewData($first->entryId, $first->placeholder, $first->entryId === null ? null : $result->scoreOf($first->entryId), $winner !== null && $winner === $first->entryId, $first->hasBye);
        $second = new BracketSideViewData($second->entryId, $second->placeholder, $second->entryId === null ? null : $result->scoreOf($second->entryId), $winner !== null && $winner === $second->entryId, $second->hasBye);

        return $this->build($round, $winner === null ? MatchState::Drawn : MatchState::Decided, $first, $second, $winner, $result->loser());
    }

    /**
     * @param  array<int, string>  $names
     * @param  array<int, BracketMatchViewData>  $resolved
     */
    private function side(RoundData $round, RoundSideData $side, array $names, array $resolved): BracketSideViewData
    {
        if ($side->sourceRoundId === null || ! $side->sourceOutcome instanceof SideOutcome) {
            return new BracketSideViewData($side->eventEntryId, null, hasBye: $round->bracket === BracketSide::Winners && ($round->bracketRound ?? 1) > 1);
        }

        $source = $resolved[$side->sourceRoundId] ?? null;
        $entryId = $side->sourceOutcome === SideOutcome::Winner ? $source?->winnerEntryId : $source?->loserEntryId;

        return new BracketSideViewData($entryId, $side->sourceOutcome->placeholder($names[$side->sourceRoundId] ?? 'an earlier round'));
    }

    private function mark(BracketSideViewData $side, int $winner): BracketSideViewData
    {
        return new BracketSideViewData($side->entryId, $side->placeholder, $side->scoreThousandths, $side->entryId === $winner, $side->hasBye);
    }

    private function build(RoundData $round, MatchState $state, BracketSideViewData $first, BracketSideViewData $second, ?int $winner = null, ?int $loser = null): BracketMatchViewData
    {
        return new BracketMatchViewData(
            roundId: $round->id,
            name: $round->name,
            bracket: $round->bracket ?? BracketSide::Winners,
            bracketRound: $round->bracketRound ?? 1,
            bracketPosition: $round->bracketPosition ?? 1,
            isConditional: $round->isConditional,
            state: $state,
            first: $first,
            second: $second,
            winnerEntryId: $winner,
            loserEntryId: $loser,
        );
    }

    /**
     * @param  list<BracketMatchViewData>  $matches
     * @param  list<int>  $entryIds
     * @param  list<LeagueRowData>  $league
     * @return array<int, int>
     */
    private function places(array $matches, array $entryIds, array $league): array
    {
        if ($league === [] || array_any($matches, static fn (BracketMatchViewData $match): bool => $match->bracket === BracketSide::Final)) {
            return $this->placings->execute($matches, $entryIds, $league);
        }

        $places = [];

        foreach ($league as $row) {
            $places[$row->entryId] = $row->rank;
        }

        return $places;
    }

    /**
     * @param  list<BracketMatchViewData>  $matches
     * @param  list<int>  $entryIds
     * @param  array<int, int>  $places
     * @return array<int, BracketTeamViewData>
     */
    private function teams(array $matches, array $entryIds, array $places, bool $isLeague): array
    {
        $isDouble = array_any($matches, static fn (BracketMatchViewData $match): bool => $match->bracket === BracketSide::Losers || $match->bracket === BracketSide::GrandFinal);
        $teams = [];

        foreach ($entryIds as $entryId) {
            $wins = count(array_filter($matches, static fn (BracketMatchViewData $match): bool => $match->winnerEntryId === $entryId));
            $losses = count(array_filter($matches, static fn (BracketMatchViewData $match): bool => $match->loserEntryId === $entryId));
            $next = array_find($matches, static fn (BracketMatchViewData $match): bool => ! $match->state->isSettled() && $match->hasEntry($entryId));
            $teams[$entryId] = new BracketTeamViewData($entryId, $this->standing($isLeague, $isDouble, $losses, $places[$entryId] ?? null), $wins, $losses, $next?->name, $places[$entryId] ?? null);
        }

        return $teams;
    }

    private function standing(bool $isLeague, bool $isDouble, int $losses, ?int $place): TeamStanding
    {
        if ($place === 1) {
            return TeamStanding::Champion;
        }

        if ($isLeague) {
            return TeamStanding::Playing;
        }

        if ($losses >= ($isDouble ? 2 : 1) || $place !== null) {
            return TeamStanding::Eliminated;
        }

        return $losses === 1 ? TeamStanding::InLosersBracket : TeamStanding::Alive;
    }
}
