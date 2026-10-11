<?php

declare(strict_types=1);

namespace App\Features\Judging\Actions;

use App\Features\Judging\DTOs\JudgeScoresData;
use App\Features\Judging\DTOs\SaveScoresData;
use App\Features\Judging\Exceptions\InvalidJudgingActionException;
use App\Features\Judging\Exceptions\InvalidScoresException;
use App\Features\Judging\Exceptions\RoundLockedException;
use App\Features\Judging\Models\JudgeRoundLock;
use App\Features\Judging\Policies\JudgingAccess;
use App\Features\Judging\Support\JudgeRoundGuard;
use App\Features\Judging\Support\JudgeSeats;
use App\Features\Judging\Support\JudgingAuthorizer;
use App\Features\Judging\Support\LockLedger;
use App\Features\Judging\Support\RoundEntries;
use App\Features\Judging\Support\ScoreStore;
use App\Features\Judging\Support\ScoreValidator;
use App\Features\Judging\Support\SetupReader;
use App\Features\Scoring\DTOs\RoundData;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(JudgingAccess::SCORE_ABILITY)]
final readonly class SaveJudgeScoresAction
{
    public function __construct(
        private JudgingAuthorizer $authorizer,
        private JudgeRoundGuard $roundGuard,
        private SetupReader $setups,
        private JudgeSeats $seats,
        private LockLedger $ledger,
        private RoundEntries $entries,
        private ScoreValidator $validator,
        private ScoreStore $scores,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, SaveScoresData $input): JudgeScoresData
    {
        $this->authorizer->authorize($actor, 'score', JudgingAccess::SCORE_ABILITY, AuditSubject::Round, $input->roundId);

        $round = $this->roundGuard->judgedRoundOf($actor, $input->context, $input->roundId);

        /** @var JudgeScoresData $saved */
        $saved = $this->database->transaction(fn (): JudgeScoresData => $this->save($input, $round));

        return $saved;
    }

    private function save(SaveScoresData $input, RoundData $round): JudgeScoresData
    {
        $setup = $this->setups->lockedModel($input->context->eventId)->toData();

        if (! $setup->isReadyForScoring()) {
            throw InvalidJudgingActionException::roundNotReady();
        }

        $seat = $this->seats->activeOf($input->context, lock: true);
        $latest = $this->ledger->latest($seat->id, $round->id);

        if ($latest instanceof JudgeRoundLock && $latest->isLocked()) {
            throw RoundLockedException::atRevision($latest->revision);
        }

        $current = $this->ledger->currentRevision($latest);

        if ($input->revision < $current) {
            throw RoundLockedException::atRevision($input->revision);
        }

        if ($input->revision > $current) {
            throw InvalidScoresException::forField('revision', 'The revision is ahead of the server.');
        }

        $this->validator->validate($input->scores, $setup, $this->entries->idsOf($round));
        $this->scores->upsert($seat->id, $round->id, $current, $input->scores);

        return new JudgeScoresData($current, false, $this->scores->forRevision($seat->id, $round->id, $current));
    }
}
