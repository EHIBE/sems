<?php

declare(strict_types=1);

namespace App\Features\Submissions\Actions;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\Contracts\PageantFinalists;
use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\EventData;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\DTOs\EnterSegmentScoresData;
use App\Features\Submissions\DTOs\NewResultData;
use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\AttachmentKind;
use App\Features\Submissions\Exceptions\InvalidResultException;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Policies\SubmissionAbilities;
use App\Features\Submissions\Support\PhotoUploader;
use App\Features\Submissions\Support\SubmissionAuthorizer;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Media\StoredPhoto;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(SubmissionAbilities::ENTER_SEGMENT_SCORES)]
final readonly class EnterSegmentScoresAction
{
    public const string REMARKS = 'Entered by COA from the tally sheet.';

    private const string DETAIL = 'The segment scores cannot be entered.';

    public function __construct(
        private SubmissionAuthorizer $authorizer,
        private EventCatalog $events,
        private PageantFinalists $finalists,
        private ResultVersions $versions,
        private SubmitResultAction $submit,
        private PhotoUploader $uploader,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, EnterSegmentScoresData $input): ResultVersionData
    {
        $this->authorizer->authorize($actor, 'enterSegmentScores', ResultVersion::class, AuditSubject::Event, SubmissionAbilities::ENTER_SEGMENT_SCORES, $input->segmentId);

        $segment = $this->unjudgedSegment($input->segmentId);
        $entries = [...$this->ranked($this->scores($segment, $input->scoresThousandths)), ...$this->absent($segment)];
        $newest = $this->versions->latestInScope($segment->id, null);

        if ($newest instanceof ResultVersionData && $newest->state->isAwaitingReview() && $newest->remarks === self::REMARKS && $this->lines($newest->entries) === $this->lines($entries)) {
            return $newest;
        }

        if ($input->photo === '') {
            throw InvalidResultException::forField('photo', 'Attach the photo of the tally sheet.', self::DETAIL);
        }

        return $this->uploader->upload(
            $input->photo,
            "results/{$segment->id}",
            fn (StoredPhoto $stored): ResultVersionData => $this->database->transaction(fn (): ResultVersionData => $this->enter($actor, $segment, $entries, $stored)),
        );
    }

    private function unjudgedSegment(int $segmentId): EventData
    {
        $segment = $this->events->find($segmentId);

        if (! $segment instanceof EventData || ! $segment->isSegment() || $segment->isJudged) {
            throw InvalidResultException::forField('event_id', 'COA enters scores only for a pageant segment that is not judged.', self::DETAIL);
        }

        return $segment;
    }

    /**
     * @return list<int> The candidates of the segment that still compete after the cuts of the earlier segments
     */
    private function competingIds(EventData $segment): array
    {
        $finalists = $this->finalists->entryIdsOf($segment->id);

        return $finalists ?? array_values(array_map(static fn (EntryData $entry): int => $entry->id, $this->events->entries($segment->id)));
    }

    /**
     * @return list<ResultEntryData>
     */
    private function absent(EventData $segment): array
    {
        $competing = $this->competingIds($segment);
        $absent = [];

        foreach ($this->events->entries($segment->id) as $entry) {
            if (! in_array($entry->id, $competing, true)) {
                $absent[] = new ResultEntryData($entry->id, EntryStatus::NoShow, null, null);
            }
        }

        return $absent;
    }

    /**
     * @param  array<int, int>  $scores
     * @return array<int, int>
     */
    private function scores(EventData $segment, array $scores): array
    {
        $entryIds = $this->competingIds($segment);
        $given = array_keys($scores);
        sort($entryIds);
        sort($given);

        if ($entryIds === [] || $given !== $entryIds) {
            throw InvalidResultException::forField('scores', 'Enter a score for every candidate of this segment.', self::DETAIL);
        }

        foreach ($scores as $score) {
            if ($score < 0 || $score > EnterSegmentScoresData::MAXIMUM_SCORE_THOUSANDTHS) {
                throw InvalidResultException::forField('scores', 'Each score must be from 0 to 100 with at most three decimals.', self::DETAIL);
            }
        }

        return $scores;
    }

    /**
     * @param  array<int, int>  $scores
     * @return list<ResultEntryData>
     */
    private function ranked(array $scores): array
    {
        arsort($scores);
        $entries = [];
        $rank = 0;
        $previous = null;
        $position = 0;

        foreach ($scores as $entryId => $score) {
            $position++;

            if ($score !== $previous) {
                $rank = $position;
                $previous = $score;
            }

            $entries[] = new ResultEntryData($entryId, EntryStatus::Competing, $rank, $score);
        }

        return $entries;
    }

    /**
     * @param  list<ResultEntryData>  $entries
     */
    private function enter(ActorData $actor, EventData $segment, array $entries, StoredPhoto $stored): ResultVersionData
    {
        $version = $this->submit->execute(ActorData::system(), new NewResultData($segment->id, null, null, null, $entries, self::REMARKS, 1));
        $attachment = $this->uploader->record($stored, AttachmentKind::ScoreSheet, $version->id, null);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::SegmentScoresEntered,
            actor: $actor,
            subject: AuditSubject::ResultVersion,
            subjectId: $version->id,
            editionId: $segment->editionId,
            after: [
                'event_id' => $segment->id,
                'scores' => array_map(static fn (ResultEntryData $entry): array => ['event_entry_id' => $entry->eventEntryId, 'raw_score' => $entry->rawScoreThousandths], $entries),
                'attachment_id' => $attachment->id,
                'sha256' => $stored->sha256,
            ],
        ));

        return $version;
    }

    /**
     * @param  array<int, ResultEntryData>  $entries
     * @return array<int, array{int|null, int|null}>
     */
    private function lines(array $entries): array
    {
        $lines = [];

        foreach ($entries as $entry) {
            $lines[$entry->eventEntryId] = [$entry->rank, $entry->rawScoreThousandths];
        }

        ksort($lines);

        return $lines;
    }
}
