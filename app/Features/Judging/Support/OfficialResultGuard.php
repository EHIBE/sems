<?php

declare(strict_types=1);

namespace App\Features\Judging\Support;

use App\Features\Events\DTOs\EventData;
use App\Features\Judging\Exceptions\InvalidJudgingActionException;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\Support\RoundScope;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\VersionState;

final readonly class OfficialResultGuard
{
    public function __construct(
        private ResultVersions $versions,
        private RoundScope $scopes,
    ) {}

    public function assertNotOfficial(EventData $event, RoundData $round): void
    {
        $history = $this->versions->history($event->id, $this->scopes->resultRoundId($event, $round));

        $isOfficial = array_any(
            $history,
            static fn (ResultVersionData $version): bool => $version->state->isOfficial() || $version->state === VersionState::Reopened,
        );

        if ($isOfficial) {
            throw InvalidJudgingActionException::resultAlreadyOfficial();
        }
    }
}
