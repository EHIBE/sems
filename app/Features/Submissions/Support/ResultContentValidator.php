<?php

declare(strict_types=1);

namespace App\Features\Submissions\Support;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\EventData;
use App\Features\Events\DTOs\MatchSettingsData;
use App\Features\Events\Enums\PeriodWinnerRule;
use App\Features\Scoring\Actions\Engines\ComputePeriodTotals;
use App\Features\Scoring\Actions\Engines\ValidateRanking;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\DTOs\EntryResultData;
use App\Features\Scoring\DTOs\RankingViolationData;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\DTOs\RoundSideData;
use App\Features\Scoring\DTOs\ValidateRankingInput;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Scoring\Enums\RankingViolation;
use App\Features\Scoring\Support\DecidingMatch;
use App\Features\Scoring\Support\RoundSides;
use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Submissions\Exceptions\InvalidResultException;

final readonly class ResultContentValidator
{
    public const int REMARKS_MAX_LENGTH = 2000;

    public const int PHOTOS_MAX = 3;

    public function __construct(
        private EventCatalog $events,
        private ValidateRanking $ranking,
        private RoundCatalog $rounds,
        private RoundSides $sides,
        private ComputePeriodTotals $periods,
    ) {}

    /**
     * @param  array<int, ResultEntryData>  $entries
     */
    public function validate(EventData $event, ?int $roundId, array $entries, ?string $remarks, int $photosExpected): void
    {
        $errors = [];

        if ($remarks !== null && mb_strlen($remarks) > self::REMARKS_MAX_LENGTH) {
            $errors['remarks'] = ['The remarks may have at most '.self::REMARKS_MAX_LENGTH.' characters.'];
        }

        if ($photosExpected < 0 || $photosExpected > self::PHOTOS_MAX) {
            $errors['photos_expected'] = ['The number of expected photos must be from 0 to '.self::PHOTOS_MAX.'.'];
        }

        $round = $roundId === null ? null : $this->rounds->find($roundId);
        $matchEntryIds = $this->matchEntryIds($round);

        $errors = [...$errors, ...($matchEntryIds === null || ! $round instanceof RoundData ? $this->entryErrors($event, $entries, $round) : $this->matchErrors(array_values($entries), $matchEntryIds, $round, $event, $remarks))];

        if ($errors !== []) {
            throw InvalidResultException::withErrors($errors);
        }
    }

    /**
     * @return list<int>|null The two entries a match round is played between; null when the scope is not a match
     */
    private function matchEntryIds(?RoundData $round): ?array
    {
        if (! $round instanceof RoundData || ! $round->isMatch()) {
            return null;
        }

        $entryIds = [];

        foreach ($this->sides->resolve([$round])[$round->id] ?? [] as $side) {
            if ($side->eventEntryId === null) {
                throw InvalidResultException::forField('round_id', 'This match waits for '.lcfirst($side->placeholder ?? 'its teams').' before it takes a result.');
            }

            $entryIds[] = $side->eventEntryId;
        }

        if (count($entryIds) !== 2) {
            throw InvalidResultException::forField('round_id', 'This match has no two sides yet.');
        }

        return $entryIds;
    }

    /**
     * @param  list<ResultEntryData>  $entries
     * @param  list<int>  $matchEntryIds
     * @return array<string, list<string>>
     */
    private function matchErrors(array $entries, array $matchEntryIds, RoundData $round, EventData $event, ?string $remarks): array
    {
        $given = array_map(static fn (ResultEntryData $entry): int => $entry->eventEntryId, $entries);
        sort($given);
        $expected = $matchEntryIds;
        sort($expected);

        if ($given !== $expected) {
            return ['entries' => ['A match result names exactly the two sides of the match.']];
        }

        foreach ($entries as $index => $entry) {
            if ($entry->rawScoreThousandths !== null && ($entry->rawScoreThousandths < 0 || $entry->rawScoreThousandths > RawScore::MAX_THOUSANDTHS)) {
                return ["entries.{$index}.raw_score" => ['The raw score must be from 0 to 99999.999.']];
            }
        }

        if (! $this->isValidOutcome($entries[0], $entries[1])) {
            return ['entries' => ['A match result is a win, a draw or a walkover: rank 1 and 2, both rank 1, or rank 1 against a side that did not play.']];
        }

        if ($round->isElimination() && $entries[0]->rank === 1 && $entries[1]->rank === 1) {
            return ['entries' => ['An elimination match needs a winner. Enter who won, or a walkover.']];
        }

        $bySide = array_column(array_map(static fn (ResultEntryData $entry): array => [$entry->eventEntryId, $entry], $entries), 1, 0);

        return $this->periodErrors($event->match, $round, $bySide[$matchEntryIds[0]], $bySide[$matchEntryIds[1]], $remarks);
    }

    /**
     * @return array<string, list<string>>
     */
    private function periodErrors(MatchSettingsData $settings, RoundData $round, ResultEntryData $first, ResultEntryData $second, ?string $remarks): array
    {
        $isWalkover = $first->status !== EntryStatus::Competing || $second->status !== EntryStatus::Competing;
        $label = mb_strtolower($settings->periodLabel ?? 'period');

        if (! $settings->hasPeriods() || $isWalkover) {
            return $first->periodScores === null && $second->periodScores === null ? [] : ['entries' => [$isWalkover ? 'A walkover has no period scores.' : 'This event does not record period scores.']];
        }

        if ($first->periodScores === null || $second->periodScores === null) {
            return ['entries' => ["Enter the score of every {$label} played."]];
        }

        $totals = $this->periods->execute($settings, DecidingMatch::is($round, $this->rounds->forEvent($round->eventId)), $first->periodScores, $second->periodScores);

        if ($totals->problem !== null) {
            return ['entries' => [$totals->problem]];
        }

        if ($first->rawScoreThousandths !== RawScore::fromInput($totals->firstTotal) || $second->rawScoreThousandths !== RawScore::fromInput($totals->secondTotal)) {
            return ['entries' => [$settings->periodWinnerRule === PeriodWinnerRule::MostPeriodsWon ? "The match score is the number of {$label}s each side won." : "The match score is the total of the {$label}s."]];
        }

        $rankedWinner = match (true) {
            $first->rank === 1 && $second->rank === 2 => RoundSideData::FIRST,
            $first->rank === 2 && $second->rank === 1 => RoundSideData::SECOND,
            default => null,
        };

        return $rankedWinner === $totals->winnerSide || trim($remarks ?? '') !== '' ? [] : ['remarks' => ["The result differs from the {$label} scores. Give the reason in the remarks."]];
    }

    private function isValidOutcome(ResultEntryData $first, ResultEntryData $second): bool
    {
        $firstPlayed = $first->status === EntryStatus::Competing;
        $secondPlayed = $second->status === EntryStatus::Competing;

        if ($firstPlayed && $secondPlayed) {
            $ranks = [$first->rank, $second->rank];
            sort($ranks);

            return $ranks === [1, 2] || $ranks === [1, 1];
        }

        if ($firstPlayed === $secondPlayed) {
            return false;
        }

        $winner = $firstPlayed ? $first : $second;
        $absent = $firstPlayed ? $second : $first;

        return $winner->rank === 1 && $absent->rank === null;
    }

    /**
     * @param  array<int, ResultEntryData>  $entries
     * @return array<string, list<string>>
     */
    private function entryErrors(EventData $event, array $entries, ?RoundData $round): array
    {
        $eventEntryIds = $round instanceof RoundData && $round->isTiebreaker
            ? array_values($round->entryOrder)
            : array_map(static fn (EntryData $entry): int => $entry->id, $this->events->entries($event->id));

        if ($eventEntryIds === []) {
            return ['entries' => ['The event has no entries to rank.']];
        }

        $errors = $this->structureErrors(array_values($entries), $eventEntryIds);

        if ($errors !== []) {
            return $errors;
        }

        return $this->rankingErrors(array_values($entries), $event);
    }

    /**
     * @param  list<ResultEntryData>  $entries
     * @param  array<int, int>  $eventEntryIds
     * @return array<string, list<string>>
     */
    private function structureErrors(array $entries, array $eventEntryIds): array
    {
        $errors = [];
        $seen = [];

        foreach ($entries as $index => $entry) {
            $field = "entries.{$index}";

            if (! in_array($entry->eventEntryId, $eventEntryIds, true)) {
                $errors["{$field}.event_entry_id"][] = 'This entry does not belong to the event.';
            } elseif (isset($seen[$entry->eventEntryId])) {
                $errors["{$field}.event_entry_id"][] = 'This entry appears more than once.';
            }

            $seen[$entry->eventEntryId] = true;

            if ($entry->rawScoreThousandths !== null && ($entry->rawScoreThousandths < 0 || $entry->rawScoreThousandths > RawScore::MAX_THOUSANDTHS)) {
                $errors["{$field}.raw_score"][] = 'The raw score must be from 0 to 99999.999.';
            }
        }

        if ($errors === [] && array_diff($eventEntryIds, array_keys($seen)) !== []) {
            $errors['entries'] = ['Every entry of the event needs exactly one result.'];
        }

        return $errors;
    }

    /**
     * @param  list<ResultEntryData>  $entries
     * @return array<string, list<string>>
     */
    private function rankingErrors(array $entries, EventData $event): array
    {
        $indexByEntry = [];
        $results = [];

        foreach ($entries as $index => $entry) {
            $indexByEntry[$entry->eventEntryId] = $index;
            $results[] = new EntryResultData($entry->eventEntryId, $entry->status, $entry->rank);
        }

        $errors = [];

        foreach ($this->ranking->execute(new ValidateRankingInput($results, $event->forfeitPolicy)) as $violation) {
            $index = $this->indexOf($violation, $indexByEntry);
            $errors["entries.{$index}.rank"][] = $this->message($violation->violation);
        }

        return $errors;
    }

    /**
     * @param  array<int, int>  $indexByEntry
     */
    private function indexOf(RankingViolationData $violation, array $indexByEntry): int
    {
        return $violation->entryId === null ? 0 : ($indexByEntry[$violation->entryId] ?? 0);
    }

    private function message(RankingViolation $violation): string
    {
        return match ($violation) {
            RankingViolation::DuplicateEntry => 'This entry appears more than once.',
            RankingViolation::MissingRank => 'A competing entry needs a rank.',
            RankingViolation::InvalidRank => 'The rank must be 1 or higher.',
            RankingViolation::UnexpectedRank => 'An entry that is not competing has no rank.',
            RankingViolation::NotCompetitionRanking => 'Ranks must be a valid ordering with no gaps.',
        };
    }
}
