<?php

declare(strict_types=1);

namespace App\Features\Judging\Actions;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Judging\DTOs\JudgeContext;
use App\Features\Judging\DTOs\JudgeEventData;
use App\Features\Judging\DTOs\JudgeRoundSummaryData;
use App\Features\Judging\Exceptions\NotFoundException;
use App\Features\Judging\Policies\JudgingAccess;
use App\Features\Judging\Support\JudgeSeats;
use App\Features\Judging\Support\JudgingAuthorizer;
use App\Features\Judging\Support\LockLedger;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\Enums\RoundKind;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;

#[RequiresAbility(JudgingAccess::SCORE_ABILITY)]
final readonly class ListJudgeAssignmentsAction
{
    public function __construct(
        private JudgingAuthorizer $authorizer,
        private JudgeSeats $seats,
        private EventCatalog $events,
        private RoundCatalog $rounds,
        private LockLedger $ledger,
    ) {}

    public function execute(ActorData $actor, JudgeContext $context): JudgeEventData
    {
        $this->authorizer->authorize($actor, 'score', JudgingAccess::SCORE_ABILITY, AuditSubject::Event, $context->eventId);

        $seat = $this->seats->activeOf($context);
        $event = $this->events->find($context->eventId);

        if (! $event instanceof EventData) {
            throw NotFoundException::for('event');
        }

        $judged = array_values(array_filter(
            $this->rounds->forEvent($event->id),
            static fn (RoundData $round): bool => $round->kind === RoundKind::Judged,
        ));

        $locks = $this->ledger->latestPerRound($seat->id, array_map(static fn (RoundData $round): int => $round->id, $judged));

        return new JudgeEventData(
            $event->id,
            $event->name,
            array_map(
                fn (RoundData $round): JudgeRoundSummaryData => new JudgeRoundSummaryData(
                    $round->id,
                    $round->name,
                    $round->sequence,
                    $this->ledger->isLocked($locks[$round->id] ?? null),
                ),
                $judged,
            ),
            $seat->id,
        );
    }
}
