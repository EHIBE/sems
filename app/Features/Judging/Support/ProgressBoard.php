<?php

declare(strict_types=1);

namespace App\Features\Judging\Support;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\EventData;
use App\Features\Judging\DTOs\CriterionData;
use App\Features\Judging\DTOs\JudgeSheetData;
use App\Features\Judging\DTOs\JudgingSetupData;
use App\Features\Judging\DTOs\RoundProgressRow;
use App\Features\Judging\DTOs\ScaleData;
use App\Features\Judging\Models\Criterion;
use App\Features\Judging\Models\Judge;
use App\Features\Judging\Models\JudgeAssignment;
use App\Features\Judging\Models\JudgeRoundLock;
use App\Features\Judging\Models\JudgeScore;
use App\Features\Judging\Models\JudgingSetup;
use App\Features\Judging\Models\Tabulation;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\Enums\RoundKind;

final readonly class ProgressBoard
{
    public function __construct(
        private EventCatalog $events,
        private RoundCatalog $rounds,
        private SetupReader $setups,
        private LockLedger $ledger,
    ) {}

    /**
     * @return list<RoundProgressRow> The judged rounds of the judged events of the current edition
     */
    public function rows(): array
    {
        $events = array_values(array_filter($this->events->forCurrentEdition(), static fn (EventData $event): bool => $event->isJudged));
        $setups = $this->setupsOf(array_map(static fn (EventData $event): int => $event->id, $events));

        if ($setups === []) {
            return [];
        }

        $roundsByEvent = [];
        $roundIds = [];
        $rounds = $this->rounds->forEvents(array_map(static fn (EventData $event): int => $event->id, $events));

        foreach ($events as $event) {
            $roundsByEvent[$event->id] = $this->judgedRounds($rounds[$event->id] ?? []);
            $roundIds = [...$roundIds, ...array_map(static fn (RoundData $round): int => $round->id, $roundsByEvent[$event->id])];
        }

        $setupIds = array_values(array_map(static fn (JudgingSetup $setup): int => $setup->id, $setups));
        $criteriaCount = $this->criteriaCount($setupIds);
        $active = $this->activeAssignmentIds($setupIds);
        $locked = $this->lockedCounts($roundIds, $active);
        $tabulated = $this->tabulatedRounds($roundIds);
        $opened = $this->openedRounds($roundIds);
        $rows = [];

        foreach ($events as $event) {
            $setup = $setups[$event->id] ?? null;

            if (! $setup instanceof JudgingSetup) {
                continue;
            }

            foreach ($roundsByEvent[$event->id] as $round) {
                $rows[] = new RoundProgressRow(
                    $event->id,
                    $event->name,
                    $round->id,
                    $round->name,
                    $round->sequence,
                    $setup->id,
                    $setup->method,
                    $setup->scale() instanceof ScaleData && ($criteriaCount[$setup->id] ?? 0) > 0,
                    count($active[$setup->id] ?? []),
                    $locked[$round->id] ?? 0,
                    isset($opened[$round->id]),
                    isset($tabulated[$round->id]),
                    $round->officialVersionId !== null,
                );
            }
        }

        return $rows;
    }

    /**
     * @return list<JudgeSheetData> The scores of every active judge of the round, labelled by handle, ordered by handle
     */
    public function sheets(int $eventId, int $roundId): array
    {
        $setup = $this->setups->find($eventId);

        if (! $setup instanceof JudgingSetupData) {
            return [];
        }

        $assignments = JudgeAssignment::query()
            ->where('judging_setup_id', $setup->id)
            ->whereNull('removed_at')
            ->get(['id', 'judging_setup_id', 'judge_id', 'removed_at']);

        $assignmentIds = array_values($assignments->map(static fn (JudgeAssignment $assignment): int => $assignment->id)->all());
        $handles = $this->handles(array_values($assignments->map(static fn (JudgeAssignment $assignment): int => $assignment->judge_id)->all()));
        $locks = $this->ledger->latestPerAssignment($roundId, $assignmentIds);
        $values = $this->valuesByAssignment($roundId, $assignmentIds);
        $entries = $this->entriesOf($eventId, $roundId);
        $sheets = [];

        foreach ($assignments as $assignment) {
            $latest = $locks[$assignment->id] ?? null;
            $revision = $this->ledger->currentRevision($latest);
            $sheets[] = new JudgeSheetData(
                $assignment->id,
                $handles[$assignment->judge_id] ?? 'Unknown judge',
                $this->ledger->isLocked($latest),
                $this->statusText($latest, $revision, isset($values[$assignment->id][$revision])),
                $this->lines($entries, $setup->criteria, $setup->scale, $values[$assignment->id][$revision] ?? []),
            );
        }

        usort($sheets, static fn (JudgeSheetData $left, JudgeSheetData $right): int => $left->handle <=> $right->handle);

        return $sheets;
    }

    /**
     * @return array<int, EntryData> The entries of the event, only the tied entries for a tiebreaker round
     */
    public function entriesOf(int $eventId, ?int $roundId = null): array
    {
        $entries = $this->events->entries($eventId);
        $round = $roundId === null ? null : $this->rounds->find($roundId);

        if (! $round instanceof RoundData || ! $round->isTiebreaker) {
            return $entries;
        }

        return array_filter($entries, static fn (EntryData $entry): bool => in_array($entry->id, $round->entryOrder, true));
    }

    /**
     * @return array<int, string> Handle keyed by assignment id of the active judges
     */
    public function activeJudges(int $eventId): array
    {
        $setup = $this->setups->find($eventId);

        if (! $setup instanceof JudgingSetupData) {
            return [];
        }

        $assignments = JudgeAssignment::query()
            ->where('judging_setup_id', $setup->id)
            ->whereNull('removed_at')
            ->get(['id', 'judging_setup_id', 'judge_id', 'removed_at']);

        $handles = $this->handles(array_values($assignments->map(static fn (JudgeAssignment $assignment): int => $assignment->judge_id)->all()));
        $labelled = [];

        foreach ($assignments as $assignment) {
            $labelled[$assignment->id] = $handles[$assignment->judge_id] ?? 'Unknown judge';
        }

        asort($labelled);

        return $labelled;
    }

    /**
     * @return array<int, string> Handle keyed by assignment id of the active judges that have locked the round
     */
    public function lockedJudges(int $eventId, int $roundId): array
    {
        $active = $this->activeJudges($eventId);
        $locks = $this->ledger->latestPerAssignment($roundId, array_keys($active));

        return array_filter($active, fn (int $assignmentId): bool => $this->ledger->isLocked($locks[$assignmentId] ?? null), ARRAY_FILTER_USE_KEY);
    }

    /**
     * @param  list<int>  $eventIds
     * @return array<int, JudgingSetup> Keyed by event id
     */
    private function setupsOf(array $eventIds): array
    {
        if ($eventIds === []) {
            return [];
        }

        $setups = [];

        foreach (JudgingSetup::query()->whereIn('event_id', $eventIds)->get(['id', 'event_id', 'method', 'scale_min', 'scale_max', 'scale_step', 'score_out_of_weight']) as $setup) {
            $setups[$setup->event_id] = $setup;
        }

        return $setups;
    }

    /**
     * @param  array<int, RoundData>  $rounds
     * @return list<RoundData>
     */
    private function judgedRounds(array $rounds): array
    {
        return array_values(array_filter(
            $rounds,
            static fn (RoundData $round): bool => $round->kind === RoundKind::Judged,
        ));
    }

    /**
     * @param  list<int>  $setupIds
     * @return array<int, int>
     */
    private function criteriaCount(array $setupIds): array
    {
        $counts = [];

        foreach (Criterion::query()->whereIn('judging_setup_id', $setupIds)->get(['id', 'judging_setup_id']) as $criterion) {
            $counts[$criterion->judging_setup_id] = ($counts[$criterion->judging_setup_id] ?? 0) + 1;
        }

        return $counts;
    }

    /**
     * @param  list<int>  $setupIds
     * @return array<int, list<int>> Active assignment ids keyed by setup id
     */
    private function activeAssignmentIds(array $setupIds): array
    {
        $active = [];

        foreach (JudgeAssignment::query()->whereIn('judging_setup_id', $setupIds)->whereNull('removed_at')->get(['id', 'judging_setup_id', 'removed_at']) as $assignment) {
            $active[$assignment->judging_setup_id][] = $assignment->id;
        }

        return $active;
    }

    /**
     * @param  list<int>  $roundIds
     * @param  array<int, list<int>>  $active
     * @return array<int, int> Number of active judges whose latest lock is locked, keyed by round id
     */
    private function lockedCounts(array $roundIds, array $active): array
    {
        $assignmentIds = array_merge([], ...array_values($active));

        if ($roundIds === [] || $assignmentIds === []) {
            return [];
        }

        $latest = [];

        foreach (JudgeRoundLock::query()->whereIn('round_id', $roundIds)->whereIn('judge_assignment_id', $assignmentIds)->orderBy('revision')->get() as $lock) {
            $latest[$lock->round_id][$lock->judge_assignment_id] = $lock;
        }

        $counts = [];

        foreach ($latest as $roundId => $locks) {
            $counts[$roundId] = count(array_filter($locks, static fn (JudgeRoundLock $lock): bool => $lock->isLocked()));
        }

        return $counts;
    }

    /**
     * @param  list<int>  $roundIds
     * @return array<int, true>
     */
    private function tabulatedRounds(array $roundIds): array
    {
        $tabulated = [];

        if ($roundIds === []) {
            return $tabulated;
        }

        foreach (Tabulation::query()->whereIn('round_id', $roundIds)->get(['id', 'round_id']) as $tabulation) {
            $tabulated[$tabulation->round_id] = true;
        }

        return $tabulated;
    }

    /**
     * @param  list<int>  $roundIds
     * @return array<int, true>
     */
    private function openedRounds(array $roundIds): array
    {
        $opened = [];

        if ($roundIds === []) {
            return $opened;
        }

        foreach (JudgeScore::query()->whereIn('round_id', $roundIds)->distinct()->get(['round_id']) as $score) {
            $opened[$score->round_id] = true;
        }

        return $opened;
    }

    /**
     * @param  list<int>  $judgeIds
     * @return array<int, string>
     */
    private function handles(array $judgeIds): array
    {
        $handles = [];

        if ($judgeIds === []) {
            return $handles;
        }

        foreach (Judge::query()->whereIn('id', $judgeIds)->get(['id', 'handle']) as $judge) {
            $handles[$judge->id] = $judge->handle;
        }

        return $handles;
    }

    /**
     * @param  list<int>  $assignmentIds
     * @return array<int, array<int, array<int, array<int, int>>>> Thousandths keyed by assignment id, revision, entry id and criterion id
     */
    private function valuesByAssignment(int $roundId, array $assignmentIds): array
    {
        $values = [];

        if ($assignmentIds === []) {
            return $values;
        }

        foreach (JudgeScore::query()->where('round_id', $roundId)->whereIn('judge_assignment_id', $assignmentIds)->get() as $score) {
            $values[$score->judge_assignment_id][$score->revision][$score->event_entry_id][$score->criterion_id] = $score->valueThousandths();
        }

        return $values;
    }

    private function statusText(?JudgeRoundLock $latest, int $revision, bool $hasScores): string
    {
        if ($this->ledger->isLocked($latest)) {
            return "Locked (revision {$revision})";
        }

        return $hasScores ? "Drafting (revision {$revision})" : 'Not started';
    }

    /**
     * @param  array<int, EntryData>  $entries
     * @param  list<CriterionData>  $criteria
     * @param  array<int, array<int, int>>  $values
     * @return list<string>
     */
    private function lines(array $entries, array $criteria, ?ScaleData $scale, array $values): array
    {
        $lines = [];

        foreach ($entries as $entry) {
            $cells = [];

            foreach ($criteria as $criterion) {
                $value = $values[$entry->id][$criterion->id] ?? null;
                $cells[] = $criterion->name.' '.($value === null ? '-' : FixedPoint::toText($value, FixedPoint::THOUSANDTHS));
            }

            $lines[] = $entry->teamCode.': '.implode(', ', $cells).'. '.$this->totalText($criteria, $scale, $values[$entry->id] ?? []);
        }

        return $lines;
    }

    /**
     * @param  list<CriterionData>  $criteria
     * @param  array<int, int>  $values  Thousandths keyed by criterion id
     */
    private function totalText(array $criteria, ?ScaleData $scale, array $values): string
    {
        if (! $scale instanceof ScaleData || $scale->maxThousandths < 1 || $criteria === []) {
            return 'Total: no scale yet';
        }

        $numerator = 0;

        foreach ($criteria as $criterion) {
            $value = $values[$criterion->id] ?? null;

            if ($value === null) {
                return 'Total: scores missing';
            }

            $numerator += $scale->isScoredOutOfWeight ? $value : $value * $criterion->weightHundredths;
        }

        $divisor = $scale->isScoredOutOfWeight ? ScaleData::THOUSANDTHS_PER_HUNDREDTH : $scale->maxThousandths;
        $tenths = intdiv(2 * $numerator + 10 * $divisor, 20 * $divisor);

        return 'Total: '.FixedPoint::toText(10 * $tenths, FixedPoint::HUNDREDTHS).' of 100';
    }
}
