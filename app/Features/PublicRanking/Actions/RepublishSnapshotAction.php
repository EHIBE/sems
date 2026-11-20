<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Actions;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\PublicRanking\DTOs\PublishedSnapshotData;
use App\Features\PublicRanking\DTOs\ReleaseResultData;
use App\Features\PublicRanking\Enums\ReleaseOutcome;
use App\Features\PublicRanking\Exceptions\SnapshotConflictException;
use App\Features\PublicRanking\Policies\PublicRankingAccess;
use App\Features\PublicRanking\Support\PublicRankingAuthorizer;
use App\Features\PublicRanking\Support\SnapshotRepublisher;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Support\Clock;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\UniqueConstraintViolationException;

#[RequiresAbility(PublicRankingAccess::RELEASE_ABILITY)]
final readonly class RepublishSnapshotAction
{
    public function __construct(
        private PublicRankingAuthorizer $authorizer,
        private CurrentEdition $editions,
        private SnapshotRepublisher $republisher,
        private ConnectionInterface $database,
        private Clock $clock,
    ) {}

    public function execute(ActorData $actor, string $reason): ReleaseResultData
    {
        $this->authorizer->authorizeRelease($actor);

        $edition = $this->editions->activeReal();

        if (! $edition instanceof EditionData) {
            return ReleaseResultData::idle();
        }

        $now = $this->clock->now();

        try {
            /** @var PublishedSnapshotData|null $snapshot */
            $snapshot = $this->database->transaction(fn (): ?PublishedSnapshotData => $this->republisher->republish($actor, $edition, $reason, $now));
        } catch (UniqueConstraintViolationException $uniqueConstraintViolationException) {
            throw SnapshotConflictException::releasedMeanwhile($edition->id, $uniqueConstraintViolationException);
        }

        if (! $snapshot instanceof PublishedSnapshotData) {
            return ReleaseResultData::idle();
        }

        return new ReleaseResultData(ReleaseOutcome::Republished, $edition->id, $snapshot->version, 0);
    }
}
