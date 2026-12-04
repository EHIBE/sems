<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Features\Events\DTOs\MatchSettingsData;
use App\Features\Events\Enums\PeriodWinnerRule;
use App\Features\Judging\Actions\LockRoundAction;
use App\Features\Judging\Actions\SaveJudgeScoresAction;
use App\Features\Judging\DTOs\JudgeContext;
use App\Features\Judging\DTOs\LockRoundData;
use App\Features\Judging\DTOs\SaveScoresData;
use App\Features\Judging\DTOs\ScoreInputData;
use App\Features\Judging\Models\Criterion;
use App\Features\Judging\Models\JudgingSetup;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Submissions\Actions\EditResultAction;
use App\Features\Submissions\Actions\ReportForfeitAction;
use App\Features\Submissions\Actions\ResolveForfeitReportAction;
use App\Features\Submissions\Actions\SubmitResultAction;
use App\Features\Submissions\DTOs\EditResultData;
use App\Features\Submissions\DTOs\NewResultData;
use App\Features\Submissions\DTOs\ReportForfeitData;
use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\ForfeitReportStatus;
use App\Features\Submissions\Models\Queries\ResultVersionReader;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Verification\Actions\AddNoteAction;
use App\Features\Verification\Actions\ApproveResultAction;
use App\Features\Verification\Actions\CorrectResultAction;
use App\Features\Verification\Actions\DiscardReopenAction;
use App\Features\Verification\Actions\LockEventAction;
use App\Features\Verification\Actions\OpenResultAction;
use App\Features\Verification\Actions\RejectResultAction;
use App\Features\Verification\Actions\ReopenResultAction;
use App\Features\Verification\Actions\WaivePhotosAction;
use App\Features\Verification\DTOs\AddNoteData;
use App\Features\Verification\DTOs\ApproveResultData;
use App\Features\Verification\DTOs\CorrectResultData;
use App\Features\Verification\DTOs\DiscardReopenData;
use App\Features\Verification\DTOs\OpenResultData;
use App\Features\Verification\DTOs\RejectResultData;
use App\Features\Verification\DTOs\ReopenResultData;
use App\Features\Verification\DTOs\WaivePhotosData;
use App\Shared\Authorization\ActorData;
use RuntimeException;

final readonly class DemoResultSteps
{
    private const int TOP_SCORE_THOUSANDTHS = 95000;

    private const int SCORE_GAP_THOUSANDTHS = 5000;

    private const int SEAT_GAP_THOUSANDTHS = 500;

    private const array WEIGHTS = [
        2 => [45, 55],
        4 => [24, 27, 22, 27],
    ];

    public function __construct(
        private SubmitResultAction $submit,
        private EditResultAction $edit,
        private ReportForfeitAction $reportForfeit,
        private ResolveForfeitReportAction $resolveForfeit,
        private OpenResultAction $open,
        private ApproveResultAction $approve,
        private RejectResultAction $reject,
        private CorrectResultAction $correct,
        private ReopenResultAction $reopen,
        private DiscardReopenAction $discard,
        private WaivePhotosAction $waive,
        private AddNoteAction $note,
        private LockEventAction $lockEvent,
        private SaveJudgeScoresAction $saveScores,
        private LockRoundAction $lockRound,
        private ResultVersionReader $versions,
    ) {}

    /**
     * @param  array<string, int>  $ranks
     */
    public function submit(DemoEventRecord $record, ?int $roundId, array $ranks, ?string $forfeit = null, int $photosExpected = 0): ResultVersionData
    {
        return $this->submitEntries($record, $roundId, $record->entries($ranks, $forfeit), null, $photosExpected);
    }

    public function submitRound(DemoEventRecord $record, DemoRoundSpec $round): ResultVersionData
    {
        $entries = $record->entries($round->ranks, $round->absent ?? ($round->isMatch() ? null : $record->spec->forfeit), $round->rawScores);

        return $this->submitEntries($record, $record->roundId($round->name), $round->isMatch() ? $this->withPeriods($record->spec->match, $entries) : $entries, $round->remarks, 0);
    }

    /**
     * @param  list<ResultEntryData>  $entries
     * @return list<ResultEntryData> The entries with period scores that add up to the match score of each side
     */
    private function withPeriods(MatchSettingsData $match, array $entries): array
    {
        if (! $match->hasPeriods() || count($entries) !== 2 || array_any($entries, static fn (ResultEntryData $entry): bool => $entry->status !== EntryStatus::Competing || $entry->rawScoreThousandths === null)) {
            return $entries;
        }

        $totals = array_map(static fn (ResultEntryData $entry): int => intdiv($entry->rawScoreThousandths ?? 0, 1000), $entries);
        $periods = $match->periodWinnerRule === PeriodWinnerRule::MostPeriodsWon
            ? $this->sets($totals[0], $totals[1])
            : [$this->split($totals[0], $match->periodCount, false), $this->split($totals[1], $match->periodCount, true)];

        return array_map(
            static fn (ResultEntryData $entry, array $scores): ResultEntryData => new ResultEntryData($entry->eventEntryId, $entry->status, $entry->rank, $entry->rawScoreThousandths, $scores),
            $entries,
            $periods,
        );
    }

    /**
     * @return array{0: list<int>, 1: list<int>} The sets of each side, the last one won by the winner of the match
     */
    private function sets(int $first, int $second): array
    {
        $firstWinsMatch = $first >= $second;
        $winnerSets = max($first, $second);
        $loserSets = min($first, $second);
        $isLoserNext = ($first + $second) % 2 === 0;
        $order = [];

        while ($winnerSets > 1 || $loserSets > 0) {
            $isLoserSet = $loserSets > 0 && ($isLoserNext || $winnerSets <= 1);
            $order[] = $isLoserSet ? ! $firstWinsMatch : $firstWinsMatch;

            if ($isLoserSet) {
                $loserSets--;
            } else {
                $winnerSets--;
            }

            $isLoserNext = ! $isLoserNext;
        }

        $order[] = $firstWinsMatch;
        $firstSets = [];
        $secondSets = [];

        foreach ($order as $index => $firstWins) {
            $setLoser = $index === 4 ? [12, 10, 13][($first + $second) % 3] : [21, 18, 19, 23, 20][($index + $first * 2 + $second) % 5];
            $setWinner = $index === 4 ? 15 : 25;
            $firstSets[] = $firstWins ? $setWinner : $setLoser;
            $secondSets[] = $firstWins ? $setLoser : $setWinner;
        }

        return [$firstSets, $secondSets];
    }

    /**
     * @return list<int> The total spread over the periods by a fixed weight pattern, the remainder in the last one
     */
    private function split(int $total, int $count, bool $isReversed): array
    {
        $pattern = self::WEIGHTS[$count] ?? array_fill(0, $count, 1);
        $weights = $isReversed ? array_reverse($pattern) : $pattern;
        $scores = [];
        $left = $total;

        foreach (array_slice($weights, 0, $count - 1) as $weight) {
            $score = min($left, (int) round($total * $weight / array_sum($weights)));
            $scores[] = $score;
            $left -= $score;
        }

        return [...$scores, $left];
    }

    /**
     * @param  array<string, int>  $ranks
     */
    public function edit(DemoEventRecord $record, ResultVersionData $version, array $ranks): ResultVersionData
    {
        return $this->edit->execute($record->volunteerFor($version->roundId), new EditResultData(
            $version->id,
            $version->versionNumber,
            DemoUuid::for($record->spec->name, (string) $version->roundId, 'edit', (string) $version->versionNumber),
            null,
            $record->entries($ranks),
            null,
            $version->photosExpected,
        ));
    }

    public function reportForfeit(DemoEventRecord $record, string $code, string $reason): int
    {
        return $this->reportForfeit->execute($record->volunteer, new ReportForfeitData($record->eventId, $record->entryId($code), $reason))->id;
    }

    public function confirmForfeit(ActorData $tabulator, int $reportId): void
    {
        $this->resolveForfeit->execute($tabulator, $reportId, ForfeitReportStatus::Confirmed);
    }

    public function open(ActorData $tabulator, ResultVersionData $version): ResultVersionData
    {
        return $this->open->execute($tabulator, new OpenResultData($version->id, $version->versionNumber));
    }

    public function approve(ActorData $tabulator, ResultVersionData $version): ResultVersionData
    {
        return $this->approve->execute($tabulator, new ApproveResultData($version->id, $version->versionNumber));
    }

    public function reject(ActorData $tabulator, ResultVersionData $version, string $reason): ResultVersionData
    {
        return $this->reject->execute($tabulator, new RejectResultData($version->id, $version->versionNumber, $reason));
    }

    /**
     * @param  list<ResultEntryData>  $entries
     */
    public function correct(ActorData $tabulator, ResultVersionData $version, array $entries, string $reason): ResultVersionData
    {
        return $this->correct->execute($tabulator, new CorrectResultData($version->id, $version->versionNumber, $entries, $reason));
    }

    /**
     * @param  list<ResultEntryData>  $entries
     */
    public function reopen(ActorData $tabulator, ResultVersionData $version, array $entries, string $reason): ResultVersionData
    {
        return $this->reopen->execute($tabulator, new ReopenResultData($version->id, $version->versionNumber, $reason, $entries));
    }

    public function discard(ActorData $tabulator, ResultVersionData $version, string $reason): ResultVersionData
    {
        return $this->discard->execute($tabulator, new DiscardReopenData($version->id, $version->versionNumber, $reason));
    }

    public function waivePhotos(ActorData $tabulator, ResultVersionData $version, string $reason): ResultVersionData
    {
        return $this->waive->execute($tabulator, new WaivePhotosData($version->id, $version->versionNumber, $reason));
    }

    public function note(ActorData $tabulator, ResultVersionData $version, string $note): void
    {
        $this->note->execute($tabulator, new AddNoteData($version->id, $note));
    }

    public function lockEvent(ActorData $tabulator, DemoEventRecord $record): void
    {
        $this->lockEvent->execute($tabulator, $record->eventId);
    }

    public function score(DemoEventRecord $record, DemoRoundSpec $round, DemoJudge $judge, int $seat, int $entryLimit = PHP_INT_MAX): void
    {
        $scores = [];

        foreach (array_slice($round->ranks, 0, $entryLimit, true) as $code => $rank) {
            foreach ($this->criterionIds($record->eventId) as $criterionId) {
                $scores[] = new ScoreInputData($record->entryId($code), $criterionId, self::TOP_SCORE_THOUSANDTHS - ($rank - 1) * self::SCORE_GAP_THOUSANDTHS - $seat * self::SEAT_GAP_THOUSANDTHS);
            }
        }

        $this->saveScores->execute($judge->actor(), new SaveScoresData(new JudgeContext($judge->judgeId, $record->eventId), $record->roundId($round->name), 1, $scores));
    }

    public function lockScores(DemoEventRecord $record, DemoRoundSpec $round, DemoJudge $judge): void
    {
        $this->lockRound->execute($judge->actor(), new LockRoundData(new JudgeContext($judge->judgeId, $record->eventId), $record->roundId($round->name)));
    }

    public function latest(DemoEventRecord $record, ?int $roundId = null): ResultVersionData
    {
        $id = ResultVersion::query()
            ->where('event_id', $record->eventId)
            ->where('round_id', $roundId)
            ->orderByDesc('version_number')
            ->value('id');

        return is_int($id) ? $this->versions->get($id) : throw new RuntimeException('The demo event '.$record->spec->name.' has no result yet.');
    }

    /**
     * @param  list<ResultEntryData>  $entries
     */
    private function submitEntries(DemoEventRecord $record, ?int $roundId, array $entries, ?string $remarks, int $photosExpected): ResultVersionData
    {
        return $this->submit->execute($record->volunteerFor($roundId), new NewResultData(
            $record->eventId,
            $roundId,
            DemoUuid::for($record->spec->name, (string) $roundId, 'submit', (string) $this->nextNumber($record->eventId, $roundId)),
            null,
            $entries,
            $remarks,
            $photosExpected,
        ));
    }

    /**
     * @return list<int>
     */
    private function criterionIds(int $eventId): array
    {
        $setupId = JudgingSetup::query()->where('event_id', $eventId)->value('id');

        return array_values(Criterion::query()
            ->where('judging_setup_id', $setupId)
            ->orderBy('sequence')
            ->get(['id'])
            ->map(static fn (Criterion $criterion): int => $criterion->id)
            ->all());
    }

    private function nextNumber(int $eventId, ?int $roundId): int
    {
        return ResultVersion::query()->where('event_id', $eventId)->where('round_id', $roundId)->count() + 1;
    }
}
