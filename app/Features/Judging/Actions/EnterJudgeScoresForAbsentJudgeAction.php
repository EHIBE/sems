<?php

declare(strict_types=1);

namespace App\Features\Judging\Actions;

use App\Features\Events\DTOs\EventData;
use App\Features\Judging\DTOs\EnterScoresData;
use App\Features\Judging\DTOs\JudgingSetupData;
use App\Features\Judging\Events\JudgeRoundLocked;
use App\Features\Judging\Exceptions\ForbiddenException;
use App\Features\Judging\Exceptions\InvalidJudgingActionException;
use App\Features\Judging\Exceptions\InvalidScoresException;
use App\Features\Judging\Models\JudgeRoundLock;
use App\Features\Judging\Models\JudgeTallyPhoto;
use App\Features\Judging\Policies\JudgingAccess;
use App\Features\Judging\Support\JudgedEvents;
use App\Features\Judging\Support\JudgeRoundGuard;
use App\Features\Judging\Support\JudgeSeats;
use App\Features\Judging\Support\JudgingAuthorizer;
use App\Features\Judging\Support\LockLedger;
use App\Features\Judging\Support\OfficialResultGuard;
use App\Features\Judging\Support\ReasonText;
use App\Features\Judging\Support\RoundEntries;
use App\Features\Judging\Support\RoundProgress;
use App\Features\Judging\Support\RoundTabulator;
use App\Features\Judging\Support\ScoreStore;
use App\Features\Judging\Support\ScoreValidator;
use App\Features\Judging\Support\SetupReader;
use App\Features\Scoring\DTOs\RoundData;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Media\PhotoStore;
use App\Shared\Media\StoredPhoto;
use App\Shared\Settings\Branding;
use App\Shared\Support\Clock;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;
use Throwable;

#[RequiresAbility(JudgingAccess::ENTER_SCORES_ABILITY)]
final readonly class EnterJudgeScoresForAbsentJudgeAction
{
    public function __construct(
        private JudgingAuthorizer $authorizer,
        private JudgedEvents $judgedEvents,
        private JudgeRoundGuard $roundGuard,
        private SetupReader $setups,
        private JudgeSeats $seats,
        private LockLedger $ledger,
        private RoundEntries $entries,
        private ScoreValidator $validator,
        private ScoreStore $scores,
        private OfficialResultGuard $officialResults,
        private RoundProgress $progress,
        private RoundTabulator $tabulator,
        private PhotoStore $photos,
        private AuditRecorder $audit,
        private Dispatcher $dispatcher,
        private Clock $clock,
        private ConnectionInterface $database,
        private Branding $branding,
    ) {}

    /**
     * @return int The revision that was written and locked
     */
    public function execute(ActorData $actor, EnterScoresData $input): int
    {
        $this->authorizer->authorize($actor, 'enterScores', JudgingAccess::ENTER_SCORES_ABILITY, AuditSubject::JudgeAssignment, $input->assignmentId);

        $enteredBy = $actor->id ?? throw ForbiddenException::to('enter scores for a judge');
        $reason = ReasonText::clean($input->reason);

        if ($input->photoBytes === '') {
            throw InvalidJudgingActionException::photoRequired();
        }

        $event = $this->judgedEvents->require($this->seats->eventIdOf($this->seats->find($input->assignmentId)));
        $round = $this->roundGuard->judgedRoundOfEvent($input->roundId, $event->id);
        $setup = $this->setups->require($event->id);

        $this->guardScores($input, $setup, $round);

        $stored = $this->photos->store($input->photoBytes, "judging/tally/{$event->id}/{$round->id}");

        try {
            /** @var int $revision */
            $revision = $this->database->transaction(fn (): int => $this->enter($actor, $enteredBy, $reason, $event, $round, $input, $stored));
        } catch (Throwable $throwable) {
            $this->photos->delete($stored->disk, $stored->path);

            throw $throwable;
        }

        return $revision;
    }

    private function guardScores(EnterScoresData $input, JudgingSetupData $setup, RoundData $round): void
    {
        $entryIds = $this->entries->idsOf($round);

        $this->validator->validate($input->scores, $setup, $entryIds);

        $missing = count($entryIds) * count($setup->criteria) - count($input->scores);

        if ($missing > 0) {
            throw InvalidScoresException::incomplete($missing);
        }
    }

    private function enter(ActorData $actor, int $enteredBy, string $reason, EventData $event, RoundData $round, EnterScoresData $input, StoredPhoto $stored): int
    {
        $setup = $this->setups->lockedModel($event->id);
        $assignment = $this->seats->find($input->assignmentId, lock: true);

        if (! $assignment->isActive()) {
            throw InvalidJudgingActionException::assignmentRemoved();
        }

        $latest = $this->ledger->latest($assignment->id, $round->id);

        if ($latest instanceof JudgeRoundLock) {
            $this->officialResults->assertNotOfficial($event, $round);
        }

        $revision = max($this->scores->highestRevision($assignment->id, $round->id), $latest instanceof JudgeRoundLock ? $latest->revision : 0) + 1;
        $now = $this->clock->now();

        if ($latest instanceof JudgeRoundLock && $latest->isLocked()) {
            $latest->unlocked_at = $now;
            $latest->unlocked_by = $enteredBy;
            $latest->unlock_reason = 'Replaced by a paper tally entered by '.$this->branding->panelLabel('tabulator').': '.$reason;
            $latest->save();
        }

        $this->scores->upsert($assignment->id, $round->id, $revision, $input->scores);

        JudgeRoundLock::query()->create([
            'judge_assignment_id' => $assignment->id,
            'round_id' => $round->id,
            'revision' => $revision,
            'locked_at' => $now,
        ]);

        $photo = new JudgeTallyPhoto;
        $photo->fill([
            'judge_assignment_id' => $assignment->id,
            'round_id' => $round->id,
            'revision' => $revision,
            'entered_by' => $enteredBy,
            'disk' => $stored->disk,
            'path' => $stored->path,
            'mime' => $stored->mime,
            'size' => $stored->size,
            'sha256' => $stored->sha256,
        ]);
        $photo->created_at = $now;
        $photo->save();

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::JudgeScoresEnteredByTabulator,
            actor: $actor,
            subject: AuditSubject::JudgeAssignment,
            subjectId: $assignment->id,
            editionId: $event->editionId,
            after: ['round_id' => $round->id, 'revision' => $revision, 'scores' => count($input->scores), 'photo_sha256' => $stored->sha256],
            reason: $reason,
        ));

        $snapshot = $this->progress->snapshot($setup->id, $round->id);

        $this->dispatcher->dispatch(new JudgeRoundLocked($event->editionId, $event->id, $round->id, $assignment->id, $revision, $snapshot->lockedCount(), $snapshot->activeCount()));

        $this->tabulator->tabulateIfComplete($setup->id, $round->id);

        return $revision;
    }
}
