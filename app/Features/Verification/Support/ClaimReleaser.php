<?php

declare(strict_types=1);

namespace App\Features\Verification\Support;

use App\Features\Submissions\Actions\TransitionResultVersionAction;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\DTOs\TransitionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Enums\VersionTransition;
use App\Features\Verification\Enums\VerificationDecision;
use App\Shared\Authorization\ActorData;

final readonly class ClaimReleaser
{
    public function __construct(
        private TransitionResultVersionAction $transition,
        private Claims $claims,
        private DecisionRecorder $decisions,
    ) {}

    public function release(ActorData $transitionActor, ?int $decidedBy, ResultVersionData $version, string $reason): ResultVersionData
    {
        $released = $this->transition->execute(
            $transitionActor,
            new TransitionData($version->id, $version->versionNumber, VersionTransition::Release, null, $reason),
        );

        $this->claims->drop($version->id);
        $this->decisions->record($version->id, VerificationDecision::ClaimExpired, $decidedBy, VersionState::UnderReview, VersionState::Submitted, $reason);

        return $released;
    }
}
