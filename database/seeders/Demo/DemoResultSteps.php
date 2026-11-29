<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Features\Judging\Actions\LockRoundAction;
use App\Features\Judging\Actions\SaveJudgeScoresAction;
use App\Features\Judging\DTOs\JudgeContext;
use App\Features\Judging\DTOs\LockRoundData;
use App\Features\Judging\DTOs\SaveScoresData;
use App\Features\Judging\DTOs\ScoreInputData;
use App\Features\Judging\Models\Criterion;
use App\Features\Judging\Models\JudgingSetup;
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
        return $this->submitEntries($record, $record->roundId($round->name), $record->entries($round->ranks, $round->absent ?? ($round->isMatch() ? null : $record->spec->forfeit), $round->rawScores), $round->remarks, 0);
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
