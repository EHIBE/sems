<?php

declare(strict_types=1);

namespace App\Features\Judging\Actions;

use App\Features\Judging\DTOs\JudgeContext;
use App\Features\Judging\DTOs\JudgeScoresData;
use App\Features\Judging\Policies\JudgingAccess;
use App\Features\Judging\Support\JudgeRoundGuard;
use App\Features\Judging\Support\JudgeSeats;
use App\Features\Judging\Support\JudgingAuthorizer;
use App\Features\Judging\Support\LockLedger;
use App\Features\Judging\Support\ScoreStore;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;

#[RequiresAbility(JudgingAccess::SCORE_ABILITY)]
final readonly class ShowJudgeScoresAction
{
    public function __construct(
        private JudgingAuthorizer $authorizer,
        private JudgeRoundGuard $roundGuard,
        private JudgeSeats $seats,
        private LockLedger $ledger,
        private ScoreStore $scores,
    ) {}

    public function execute(ActorData $actor, JudgeContext $context, int $roundId): JudgeScoresData
    {
        $this->authorizer->authorize($actor, 'score', JudgingAccess::SCORE_ABILITY, AuditSubject::Round, $roundId);

        $round = $this->roundGuard->judgedRoundOf($actor, $context, $roundId);
        $seat = $this->seats->activeOf($context);
        $latest = $this->ledger->latest($seat->id, $round->id);
        $revision = $this->ledger->currentRevision($latest);

        return new JudgeScoresData(
            $revision,
            $this->ledger->isLocked($latest),
            $this->scores->forRevision($seat->id, $round->id, $revision),
        );
    }
}
