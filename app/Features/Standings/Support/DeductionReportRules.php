<?php

declare(strict_types=1);

namespace App\Features\Standings\Support;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\Contracts\RoundSchedule;
use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\EventData;
use App\Features\Events\DTOs\ScheduledRoundData;
use App\Features\Standings\DTOs\AdditionData;
use App\Features\Standings\DTOs\DeductionReportData;
use App\Features\Standings\Enums\DeductionKind;
use App\Features\Standings\Enums\DeductionReportStatus;
use App\Features\Standings\Enums\DeliberationStatus;
use App\Features\Standings\Exceptions\DeductionReportStateException;
use App\Features\Standings\Exceptions\ForbiddenException;
use App\Features\Standings\Exceptions\InvalidDeductionReportException;
use App\Features\Standings\Models\DeductionReport;
use App\Features\Standings\Models\Deliberation;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\Enums\VersionState;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Support\Clock;

final readonly class DeductionReportRules
{
    private const string ONE_LINE = '/\p{C}/u';

    private const string MULTI_LINE = '/[^\P{C}\n\r\t]/u';

    public function __construct(
        private CurrentEdition $editions,
        private EventCatalog $catalog,
        private RoundSchedule $rounds,
        private ResultVersions $versions,
        private AuditRecorder $audit,
        private Clock $clock,
    ) {}

    /**
     * @return array{guideline_article: string, note: string}
     */
    public function assertInput(DeductionReportData $data, bool $photosRequired): array
    {
        $this->assertAmount($data);

        if ($data->occurredAt->greaterThan($this->clock->now())) {
            throw InvalidDeductionReportException::inTheFuture();
        }

        $count = count($data->photos);

        if (($photosRequired || $count > 0) && ($count < DeductionReportData::MINIMUM_PHOTOS || $count > DeductionReportData::MAXIMUM_PHOTOS)) {
            throw InvalidDeductionReportException::photoCount(DeductionReportData::MINIMUM_PHOTOS, DeductionReportData::MAXIMUM_PHOTOS);
        }

        $isAddition = $data->direction->isAddition();

        return [
            'guideline_article' => $this->text($data->guidelineArticle, 'guideline article', $isAddition ? AdditionData::MINIMUM_TITLE_LENGTH : 1, DeductionReportData::MAXIMUM_ARTICLE_LENGTH, self::ONE_LINE),
            'note' => $this->text($data->note, 'note', DeductionReportData::MINIMUM_NOTE_LENGTH, $isAddition ? AdditionData::MAXIMUM_NOTE_LENGTH : DeductionReportData::MAXIMUM_NOTE_LENGTH, self::MULTI_LINE),
        ];
    }

    public function segmentOf(DeductionReport $report): ?EventData
    {
        $event = $report->event_id === null ? null : $this->catalog->find($report->event_id);

        return $event instanceof EventData && $event->isSegment() ? $event : null;
    }

    /**
     * @return list<int>
     */
    public function segmentIds(int $editionId): array
    {
        $ids = [];

        foreach ($this->catalog->forEdition($editionId) as $event) {
            if ($event->isSegment()) {
                $ids[] = $event->id;
            }
        }

        return $ids;
    }

    public function assertCrownOpen(EventData $segment): void
    {
        $pageant = $this->catalog->find($segment->parentEventId ?? 0);

        if (! $pageant instanceof EventData || ($pageant->officialVersionId === null && ! $pageant->isLocked())) {
            return;
        }

        if ($this->versions->latestInScope($pageant->id, null)?->state === VersionState::Reopened) {
            return;
        }

        throw DeductionReportStateException::crownApproved($segment->name, $pageant->name);
    }

    public function assertOpen(int $editionId): ?Deliberation
    {
        $edition = $this->editions->find($editionId);

        if (! $edition instanceof EditionData || $edition->status !== EditionStatus::Active) {
            throw DeductionReportStateException::closed($editionId);
        }

        $deliberation = Deliberation::lockedFor($editionId);

        if ($deliberation instanceof Deliberation && $deliberation->status === DeliberationStatus::Finalized) {
            throw DeductionReportStateException::closed($editionId);
        }

        return $deliberation;
    }

    public function assertScope(DeductionReportData $data): void
    {
        if ($data->direction->isAddition()) {
            $this->assertAdditionScope($data);

            return;
        }

        if ($data->categoryId !== null) {
            $this->assertCategoryScope($data, $data->categoryId);

            return;
        }

        $event = $data->eventId === null ? null : $this->catalog->find($data->eventId);

        if (! $event instanceof EventData || $event->editionId !== $data->editionId || ! $event->countsTowardStandings() && ! $event->isSegment()) {
            throw InvalidDeductionReportException::eventNotReportable($data->eventId ?? 0);
        }

        $this->assertKind($event, $data->kind);

        $teamIds = array_map(static fn (EntryData $entry): int => $entry->teamId, $this->catalog->entries($event->id));
        $entries = count(array_keys($teamIds, $data->teamId, true));

        if ($entries === 0) {
            throw InvalidDeductionReportException::teamNotEntered($event->id, $data->teamId);
        }

        if ($event->isSegment() && $entries > 1) {
            throw InvalidDeductionReportException::teamHasSeveralCandidates($event->id, $data->teamId);
        }

        if ($data->roundId === null) {
            return;
        }

        $round = $this->rounds->findMany([$data->roundId])[$data->roundId] ?? null;

        if (! $round instanceof ScheduledRoundData || $round->eventId !== $event->id) {
            throw InvalidDeductionReportException::roundNotInEvent($data->roundId);
        }
    }

    public function lockedReport(int $editionId, int $reportId): DeductionReport
    {
        $report = DeductionReport::query()->where('edition_id', $editionId)->lockForUpdate()->find($reportId);

        if (! $report instanceof DeductionReport) {
            throw InvalidDeductionReportException::notFound($reportId);
        }

        return $report;
    }

    public function lockedOwnPendingReport(ActorData $actor, int $editionId, int $reportId): DeductionReport
    {
        $report = $this->lockedReport($editionId, $reportId);

        if ($report->filed_by !== $actor->id) {
            throw InvalidDeductionReportException::notFound($reportId);
        }

        $this->assertPending($report);

        return $report;
    }

    public function assertNotOwn(ActorData $actor, DeductionReport $report): void
    {
        if ($report->filed_by === $actor->id) {
            throw ForbiddenException::ownReport();
        }
    }

    public function assertPending(DeductionReport $report): void
    {
        if (! $report->status->isPending()) {
            throw DeductionReportStateException::notPending($report->status);
        }
    }

    public function reopen(ActorData $actor, DeductionReport $report, string $reason): void
    {
        $report->update([
            'status' => DeductionReportStatus::Pending,
            'reviewed_by' => null,
            'reviewed_at' => null,
            'review_reason' => $reason,
        ]);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::DeductionReportReopened,
            actor: $actor,
            subject: AuditSubject::DeductionReport,
            subjectId: $report->id,
            editionId: $report->edition_id,
            before: ['status' => DeductionReportStatus::Approved->value],
            after: ['status' => DeductionReportStatus::Pending->value],
            reason: $reason,
        ));
    }

    /**
     * @return list<string> Each pending report as "team in event", by event then team
     */
    public function pendingLabels(int $editionId): array
    {
        $reports = DeductionReport::query()
            ->where('edition_id', $editionId)
            ->where('status', DeductionReportStatus::Pending)
            ->orderBy('event_id')
            ->orderBy('team_id')
            ->get(['id', 'direction', 'event_id', 'category_id', 'team_id']);

        if ($reports->isEmpty()) {
            return [];
        }

        $events = [];
        $teams = [];
        $categories = [];

        foreach ($this->catalog->forEdition($editionId) as $event) {
            $events[$event->id] = $event->name;
            $categories[$event->categoryId] = $event->categoryName;
        }

        foreach ($this->catalog->entriesForEvents(array_keys($events)) as $entries) {
            foreach ($entries as $entry) {
                $teams[$entry->teamId] = $entry->teamCode;
            }
        }

        return array_values($reports->map(static fn (DeductionReport $report): string => ($teams[$report->team_id] ?? 'Team '.$report->team_id).($report->isAddition() ? ' addition' : '').' in '.($report->category_id === null
            ? ($report->event_id === null ? 'the whole edition' : $events[$report->event_id] ?? 'event '.$report->event_id)
            : ($categories[$report->category_id] ?? 'category '.$report->category_id).' total'))->all());
    }

    private function assertAmount(DeductionReportData $data): void
    {
        if ($data->kind->isPercent()) {
            if ($data->percentHundredths === null || $data->percentHundredths < 1 || $data->percentHundredths > DeductionReportData::MAXIMUM_PERCENT_HUNDREDTHS) {
                throw InvalidDeductionReportException::percentOutOfRange();
            }

            return;
        }

        if ($data->pointsTenths <= 0) {
            throw InvalidDeductionReportException::amountNotPositive();
        }

        if ($data->pointsTenths > DeductionReportData::MAXIMUM_POINTS_TENTHS) {
            throw InvalidDeductionReportException::amountTooLarge(DeductionReportData::MAXIMUM_POINTS_TENTHS);
        }
    }

    private function assertAdditionScope(DeductionReportData $data): void
    {
        if ($data->categoryId !== null || $data->roundId !== null || $data->kind !== DeductionKind::Fixed) {
            throw InvalidDeductionReportException::additionTarget();
        }

        $scored = [];

        foreach ($this->catalog->forEdition($data->editionId) as $event) {
            if ($event->countsTowardStandings()) {
                $scored[$event->id] = true;
            }
        }

        if ($data->eventId !== null && ! isset($scored[$data->eventId])) {
            throw InvalidDeductionReportException::additionEventNotReportable($data->eventId);
        }

        $eventIds = $data->eventId === null ? array_keys($scored) : [$data->eventId];

        foreach ($this->catalog->entriesForEvents($eventIds) as $entries) {
            foreach ($entries as $entry) {
                if ($entry->teamId === $data->teamId) {
                    return;
                }
            }
        }

        throw InvalidDeductionReportException::teamNotEntered($data->eventId ?? 0, $data->teamId);
    }

    private function assertCategoryScope(DeductionReportData $data, int $categoryId): void
    {
        if ($data->eventId !== null || $data->roundId !== null) {
            throw InvalidDeductionReportException::oneTarget();
        }

        if ($data->kind !== DeductionKind::Fixed) {
            throw InvalidDeductionReportException::categoryNeedsFixed();
        }

        $eventIds = [];

        foreach ($this->catalog->forEdition($data->editionId) as $event) {
            if ($event->categoryId === $categoryId && $event->countsTowardStandings()) {
                $eventIds[] = $event->id;
            }
        }

        if ($eventIds === []) {
            throw InvalidDeductionReportException::categoryNotReportable($categoryId);
        }

        foreach ($this->catalog->entriesForEvents($eventIds) as $entries) {
            foreach ($entries as $entry) {
                if ($entry->teamId === $data->teamId) {
                    return;
                }
            }
        }

        throw InvalidDeductionReportException::teamNotInCategory($categoryId, $data->teamId);
    }

    private function assertKind(EventData $event, DeductionKind $kind): void
    {
        if (! $event->isSegment() && $kind !== DeductionKind::Fixed) {
            throw InvalidDeductionReportException::kindNeedsSegment();
        }

        if ($kind === DeductionKind::PerJudge && ! $event->isJudged) {
            throw InvalidDeductionReportException::perJudgeNeedsJudges();
        }
    }

    private function text(string $value, string $field, int $minimum, int $maximum, string $forbidden): string
    {
        $trimmed = trim($value);
        $length = mb_strlen($trimmed);

        if (preg_match($forbidden, $trimmed) !== 0) {
            throw InvalidDeductionReportException::notPlainText($field);
        }

        if ($length < $minimum || $length > $maximum) {
            throw InvalidDeductionReportException::textLength($field, $minimum, $maximum);
        }

        return $trimmed;
    }
}
