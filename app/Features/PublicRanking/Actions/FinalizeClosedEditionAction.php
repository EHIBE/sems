<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Actions;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\PublicRanking\DTOs\PublishedSnapshotData;
use App\Features\PublicRanking\DTOs\ReleaseResultData;
use App\Features\PublicRanking\Enums\ReleaseOutcome;
use App\Features\PublicRanking\Models\Queries\PublicSnapshotLocator;
use App\Features\PublicRanking\Policies\PublicRankingAccess;
use App\Features\PublicRanking\Support\PublicRankingAuthorizer;
use App\Features\PublicRanking\Support\SnapshotDelivery;
use App\Features\PublicRanking\Support\SnapshotPublisher;
use App\Features\Standings\Contracts\StandingsQuery;
use App\Features\Standings\DTOs\StandingsData;
use App\Features\Standings\Enums\StandingView;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Support\Clock;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(PublicRankingAccess::RELEASE_ABILITY)]
final readonly class FinalizeClosedEditionAction
{
    public function __construct(
        private PublicRankingAuthorizer $authorizer,
        private PublicSnapshotLocator $snapshots,
        private CurrentEdition $editions,
        private StandingsQuery $standings,
        private SnapshotPublisher $publisher,
        private SnapshotDelivery $delivery,
        private RewriteSnapshotFileAction $rewrite,
        private ConnectionInterface $database,
        private Clock $clock,
    ) {}

    public function execute(ActorData $actor): ReleaseResultData
    {
        $this->authorizer->authorizeRelease($actor);

        $latest = $this->snapshots->latest();

        if (! $latest instanceof PublishedSnapshotData) {
            return $this->rewrite->execute($actor);
        }

        $edition = $this->editions->find($latest->editionId);

        if (! $edition instanceof EditionData || ! $this->isClosedReal($edition)) {
            return ReleaseResultData::idle();
        }

        if (($latest->payload['final'] ?? false) === true) {
            return $this->rewrite->execute($actor);
        }

        $released = $this->standings->latest($edition->id, StandingView::Released);

        if (! $released instanceof StandingsData) {
            return ReleaseResultData::idle();
        }

        $now = $this->clock->now();

        /** @var PublishedSnapshotData $snapshot */
        $snapshot = $this->database->transaction(
            fn (): PublishedSnapshotData => $this->publisher->store($actor, $edition, $released, $now, true, 0, 'edition_closed'),
        );

        $this->delivery->deliver($snapshot, 0, $now);

        return new ReleaseResultData(ReleaseOutcome::Finalized, $edition->id, $snapshot->version, 0);
    }

    private function isClosedReal(EditionData $edition): bool
    {
        return ! $edition->isRehearsal() && $edition->status === EditionStatus::Closed;
    }
}
