<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Actions;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\PublicRanking\DTOs\ReleasedSnapshotData;
use App\Features\PublicRanking\DTOs\ReleaseResultData;
use App\Features\PublicRanking\Enums\ReleaseOutcome;
use App\Features\PublicRanking\Exceptions\ReleaseFailedException;
use App\Features\PublicRanking\Policies\PublicRankingAccess;
use App\Features\PublicRanking\Support\PublicRankingAuthorizer;
use App\Features\PublicRanking\Support\SnapshotDelivery;
use App\Features\PublicRanking\Support\SnapshotPublisher;
use App\Features\Standings\Actions\RecomputeStandingsAction;
use App\Features\Standings\DTOs\StandingsData;
use App\Features\Standings\Enums\StandingView;
use App\Features\Submissions\Actions\MarkVersionsPublishedAction;
use App\Features\Submissions\Contracts\ReleasableResults;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(PublicRankingAccess::RELEASE_ABILITY)]
final readonly class ReleaseDueAction
{
    public function __construct(
        private PublicRankingAuthorizer $authorizer,
        private CurrentEdition $editions,
        private ReleasableResults $releasable,
        private MarkVersionsPublishedAction $publish,
        private RecomputeStandingsAction $recompute,
        private SnapshotPublisher $publisher,
        private SnapshotDelivery $delivery,
        private RewriteSnapshotFileAction $rewrite,
        private FinalizeClosedEditionAction $finalize,
        private ConnectionInterface $database,
        private Clock $clock,
    ) {}

    public function execute(ActorData $actor): ReleaseResultData
    {
        $this->authorizer->authorizeRelease($actor);

        $edition = $this->editions->activeReal();

        if (! $edition instanceof EditionData) {
            return $this->finalize->execute($actor);
        }

        $now = $this->clock->now();
        $due = $this->releasable->dueVersionIds($edition->id, $now);

        if ($due === []) {
            return $this->rewrite->execute($actor);
        }

        /** @var ReleasedSnapshotData|null $released */
        $released = $this->database->transaction(fn (): ?ReleasedSnapshotData => $this->release($actor, $edition, $due, $now));

        if (! $released instanceof ReleasedSnapshotData) {
            return $this->rewrite->execute($actor);
        }

        $this->delivery->deliver($released->snapshot, $released->versionsReleased, $now);

        return new ReleaseResultData(ReleaseOutcome::Released, $edition->id, $released->snapshot->version, $released->versionsReleased);
    }

    /**
     * @param  array<int, int>  $due
     */
    private function release(ActorData $actor, EditionData $edition, array $due, CarbonImmutable $now): ?ReleasedSnapshotData
    {
        $published = $this->publish->execute($actor, $due, $now);

        if ($published === 0) {
            return null;
        }

        $standings = $this->recompute->execute($actor, $edition->id, StandingView::Released)[0] ?? null;

        if (! $standings instanceof StandingsData) {
            throw ReleaseFailedException::noStandings($edition->id);
        }

        return new ReleasedSnapshotData(
            $this->publisher->store($actor, $edition, $standings, $now, false, $published),
            $published,
        );
    }
}
