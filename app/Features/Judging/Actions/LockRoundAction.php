<?php

declare(strict_types=1);

namespace App\Features\Judging\Actions;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Judging\DTOs\CriterionData;
use App\Features\Judging\DTOs\JudgeLockData;
use App\Features\Judging\DTOs\LockRoundData;
use App\Features\Judging\Events\JudgeRoundLocked;
use App\Features\Judging\Exceptions\InvalidJudgingActionException;
use App\Features\Judging\Exceptions\InvalidScoresException;
use App\Features\Judging\Exceptions\NotFoundException;
use App\Features\Judging\Models\JudgeAssignment;
use App\Features\Judging\Models\JudgeRoundLock;
use App\Features\Judging\Models\JudgingSetup;
use App\Features\Judging\Policies\JudgingAccess;
use App\Features\Judging\Support\JudgeRoundGuard;
use App\Features\Judging\Support\JudgeSeats;
use App\Features\Judging\Support\JudgingAuthorizer;
use App\Features\Judging\Support\LockLedger;
use App\Features\Judging\Support\RoundEntries;
use App\Features\Judging\Support\RoundProgress;
use App\Features\Judging\Support\RoundTabulator;
use App\Features\Judging\Support\ScoreStore;
use App\Features\Judging\Support\SetupReader;
use App\Features\Scoring\DTOs\RoundData;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Support\Clock;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(JudgingAccess::SCORE_ABILITY)]
final readonly class LockRoundAction
{
    public function __construct(
        private JudgingAuthorizer $authorizer,
        private JudgeRoundGuard $roundGuard,
        private EventCatalog $events,
        private SetupReader $setups,
        private JudgeSeats $seats,
        private LockLedger $ledger,
        private RoundEntries $entries,
        private ScoreStore $scores,
        private RoundProgress $progress,
        private RoundTabulator $tabulator,
        private AuditRecorder $audit,
        private Dispatcher $dispatcher,
        private Clock $clock,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, LockRoundData $input): JudgeLockData
    {
        $this->authorizer->authorize($actor, 'score', JudgingAccess::SCORE_ABILITY, AuditSubject::Round, $input->roundId);

        $round = $this->roundGuard->judgedRoundOf($actor, $input->context, $input->roundId);
        $event = $this->events->find($input->context->eventId) ?? throw NotFoundException::for('event');

        /** @var JudgeLockData $locked */
        $locked = $this->database->transaction(fn (): JudgeLockData => $this->lock($actor, $input, $event, $round));

        return $locked;
    }

    private function lock(ActorData $actor, LockRoundData $input, EventData $event, RoundData $round): JudgeLockData
    {
        $setupModel = $this->setups->lockedModel($event->id);
        $setup = $setupModel->toData();

        if (! $setup->isReadyForScoring()) {
            throw InvalidJudgingActionException::roundNotReady();
        }

        $seat = $this->seats->activeOf($input->context, lock: true);
        $latest = $this->ledger->latest($seat->id, $round->id);

        if ($latest instanceof JudgeRoundLock && $latest->isLocked()) {
            return new JudgeLockData($latest->revision, $latest->locked_at);
        }

        $revision = $this->ledger->currentRevision($latest);
        $this->guardComplete($seat, $round, $revision, $setup->criteria);

        $lock = JudgeRoundLock::query()->create([
            'judge_assignment_id' => $seat->id,
            'round_id' => $round->id,
            'revision' => $revision,
            'locked_at' => $this->clock->now(),
        ]);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::JudgeLocked,
            actor: $actor,
            subject: AuditSubject::JudgeAssignment,
            subjectId: $seat->id,
            editionId: $event->editionId,
            after: ['round_id' => $round->id, 'revision' => $revision],
        ));

        $this->announce($event, $round, $seat, $setupModel, $revision);

        return new JudgeLockData($lock->revision, $lock->locked_at);
    }

    /**
     * @param  list<CriterionData>  $criteria
     */
    private function guardComplete(JudgeAssignment $seat, RoundData $round, int $revision, array $criteria): void
    {
        $entryIds = $this->entries->idsOf($round);
        $expected = count($entryIds) * count($criteria);
        $have = $this->scores->countCovering(
            $seat->id,
            $round->id,
            $revision,
            $entryIds,
            array_map(static fn (CriterionData $criterion): int => $criterion->id, $criteria),
        );

        if ($have < $expected) {
            throw InvalidScoresException::incomplete($expected - $have);
        }
    }

    private function announce(EventData $event, RoundData $round, JudgeAssignment $seat, JudgingSetup $setup, int $revision): void
    {
        $snapshot = $this->progress->snapshot($setup->id, $round->id);

        $this->dispatcher->dispatch(new JudgeRoundLocked(
            $event->editionId,
            $event->id,
            $round->id,
            $seat->id,
            $revision,
            $snapshot->lockedCount(),
            $snapshot->activeCount(),
        ));

        $this->tabulator->tabulateIfComplete($setup->id, $round->id);
    }
}
