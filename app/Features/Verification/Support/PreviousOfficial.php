<?php

declare(strict_types=1);

namespace App\Features\Verification\Support;

use App\Features\Submissions\Actions\TransitionResultVersionAction;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\DTOs\TransitionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Enums\VersionTransition;
use App\Features\Verification\Enums\VerificationDecision;
use App\Features\Verification\Exceptions\ScopeMismatchException;
use App\Shared\Authorization\ActorData;

final readonly class PreviousOfficial
{
    public function __construct(
        private Subjects $subjects,
        private OfficialPointer $pointer,
        private TransitionResultVersionAction $transition,
        private DecisionRecorder $decisions,
    ) {}

    public function of(ResultVersionData $replacement): ?ResultVersionData
    {
        $previousId = $this->pointer->currentVersionId($replacement);

        if ($previousId === null || $previousId === $replacement->id) {
            return null;
        }

        $previous = $this->subjects->version($previousId);

        if ($previous->eventId !== $replacement->eventId || $previous->roundId !== $replacement->roundId) {
            throw ScopeMismatchException::pointerOutsideScope($previous->id);
        }

        return $previous->state->isOfficial() ? $previous : null;
    }

    public function supersede(ActorData $actor, ResultVersionData $previous, ResultVersionData $replacement): void
    {
        $reason = "Replaced by version {$replacement->versionNumber}.";

        $this->transition->execute(
            $actor,
            new TransitionData($previous->id, $previous->versionNumber, VersionTransition::Supersede, null, $reason),
        );

        $this->decisions->record($previous->id, VerificationDecision::Superseded, null, $previous->state, VersionState::Superseded, $reason);
    }
}
