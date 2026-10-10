<?php

declare(strict_types=1);

namespace App\Features\Judging\Support;

use App\Features\Judging\DTOs\JudgeContext;
use App\Features\Judging\Exceptions\InvalidJudgingActionException;
use App\Features\Judging\Exceptions\NotFoundException;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\Enums\RoundKind;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;

final readonly class JudgeRoundGuard
{
    public const string OUT_OF_SCOPE = 'judging.round_out_of_scope';

    public function __construct(
        private RoundCatalog $rounds,
        private JudgingAuthorizer $authorizer,
    ) {}

    public function judgedRoundOf(ActorData $judge, JudgeContext $context, int $roundId): RoundData
    {
        $round = $this->rounds->find($roundId);

        if (! $round instanceof RoundData || $round->eventId !== $context->eventId) {
            $this->authorizer->deny($judge, self::OUT_OF_SCOPE, AuditSubject::Round, $roundId, null);

            throw NotFoundException::for('round');
        }

        if ($round->kind !== RoundKind::Judged) {
            throw NotFoundException::for('round');
        }

        return $round;
    }

    public function judgedRoundOfEvent(int $roundId, int $eventId): RoundData
    {
        $round = $this->rounds->find($roundId);

        if (! $round instanceof RoundData || $round->eventId !== $eventId) {
            throw NotFoundException::for('round');
        }

        if ($round->kind !== RoundKind::Judged) {
            throw InvalidJudgingActionException::roundNotJudged();
        }

        return $round;
    }
}
