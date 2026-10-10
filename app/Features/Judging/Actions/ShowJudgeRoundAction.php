<?php

declare(strict_types=1);

namespace App\Features\Judging\Actions;

use App\Features\Judging\DTOs\JudgeContext;
use App\Features\Judging\DTOs\JudgeRoundData;
use App\Features\Judging\DTOs\ScaleData;
use App\Features\Judging\Exceptions\InvalidJudgingActionException;
use App\Features\Judging\Models\JudgeRoundLock;
use App\Features\Judging\Policies\JudgingAccess;
use App\Features\Judging\Support\JudgeRoundGuard;
use App\Features\Judging\Support\JudgeSeats;
use App\Features\Judging\Support\JudgingAuthorizer;
use App\Features\Judging\Support\LockLedger;
use App\Features\Judging\Support\RoundEntries;
use App\Features\Judging\Support\SetupReader;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;

#[RequiresAbility(JudgingAccess::SCORE_ABILITY)]
final readonly class ShowJudgeRoundAction
{
    public function __construct(
        private JudgingAuthorizer $authorizer,
        private JudgeRoundGuard $roundGuard,
        private JudgeSeats $seats,
        private SetupReader $setups,
        private RoundEntries $entries,
        private LockLedger $ledger,
    ) {}

    public function execute(ActorData $actor, JudgeContext $context, int $roundId): JudgeRoundData
    {
        $this->authorizer->authorize($actor, 'score', JudgingAccess::SCORE_ABILITY, AuditSubject::Round, $roundId);

        $round = $this->roundGuard->judgedRoundOf($actor, $context, $roundId);
        $seat = $this->seats->activeOf($context);
        $setup = $this->setups->require($context->eventId);

        if (! $setup->scale instanceof ScaleData || $setup->criteria === []) {
            throw InvalidJudgingActionException::roundNotReady();
        }

        $latest = $this->ledger->latest($seat->id, $round->id);
        $isLocked = $this->ledger->isLocked($latest);

        return new JudgeRoundData(
            $round->id,
            $round->name,
            $this->entries->of($round),
            $setup->criteria,
            $setup->scale,
            $isLocked,
            $isLocked && $latest instanceof JudgeRoundLock ? $latest->locked_at : null,
        );
    }
}
