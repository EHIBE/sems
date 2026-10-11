<?php

declare(strict_types=1);

namespace App\Features\Submissions\Support;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\EventData;
use App\Features\Scoring\Actions\Engines\ValidateRanking;
use App\Features\Scoring\DTOs\EntryResultData;
use App\Features\Scoring\DTOs\RankingViolationData;
use App\Features\Scoring\DTOs\ValidateRankingInput;
use App\Features\Scoring\Enums\RankingViolation;
use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Submissions\Exceptions\InvalidResultException;

final readonly class ResultContentValidator
{
    public const int REMARKS_MAX_LENGTH = 2000;

    public const int PHOTOS_MAX = 3;

    public function __construct(
        private EventCatalog $events,
        private ValidateRanking $ranking,
    ) {}

    /**
     * @param  array<int, ResultEntryData>  $entries
     */
    public function validate(EventData $event, array $entries, ?string $remarks, int $photosExpected): void
    {
        $errors = [];

        if ($remarks !== null && mb_strlen($remarks) > self::REMARKS_MAX_LENGTH) {
            $errors['remarks'] = ['The remarks may have at most '.self::REMARKS_MAX_LENGTH.' characters.'];
        }

        if ($photosExpected < 0 || $photosExpected > self::PHOTOS_MAX) {
            $errors['photos_expected'] = ['The number of expected photos must be from 0 to '.self::PHOTOS_MAX.'.'];
        }

        $errors = [...$errors, ...$this->entryErrors($event, $entries)];

        if ($errors !== []) {
            throw InvalidResultException::withErrors($errors);
        }
    }

    /**
     * @param  array<int, ResultEntryData>  $entries
     * @return array<string, list<string>>
     */
    private function entryErrors(EventData $event, array $entries): array
    {
        $eventEntryIds = array_map(static fn (EntryData $entry): int => $entry->id, $this->events->entries($event->id));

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
