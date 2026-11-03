<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Actions;

use App\Features\Directory\Contracts\CategoryList;
use App\Features\Directory\Contracts\DepartmentList;
use App\Features\Directory\DTOs\DepartmentData;
use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\PublicRanking\Actions\Engines\RefreshDirectoryIdentity;
use App\Features\PublicRanking\DTOs\PublishedSnapshotData;
use App\Features\PublicRanking\DTOs\ReleaseResultData;
use App\Features\PublicRanking\Enums\ReleaseOutcome;
use App\Features\PublicRanking\Exceptions\SnapshotConflictException;
use App\Features\PublicRanking\Exceptions\SnapshotWriteException;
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
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\Connection;
use Illuminate\Database\UniqueConstraintViolationException;

#[RequiresAbility(PublicRankingAccess::RELEASE_ABILITY)]
final readonly class RepublishSnapshotAction
{
    public function __construct(
        private PublicRankingAuthorizer $authorizer,
        private CurrentEdition $editions,
        private PublicSnapshotLocator $snapshots,
        private StandingsQuery $standings,
        private DepartmentList $departments,
        private CategoryList $categories,
        private RefreshDirectoryIdentity $identity,
        private SnapshotPublisher $publisher,
        private SnapshotDelivery $delivery,
        private Connection $database,
        private ExceptionHandler $exceptions,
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
            $snapshot = $this->database->transaction(fn (): ?PublishedSnapshotData => $this->republish($actor, $edition, $reason, $now));
        } catch (UniqueConstraintViolationException $uniqueConstraintViolationException) {
            throw SnapshotConflictException::releasedMeanwhile($edition->id, $uniqueConstraintViolationException);
        }

        if (! $snapshot instanceof PublishedSnapshotData) {
            return ReleaseResultData::idle();
        }

        $this->database->afterCommit(fn () => $this->deliver($snapshot, $now));

        return new ReleaseResultData(ReleaseOutcome::Republished, $edition->id, $snapshot->version, 0);
    }

    private function republish(ActorData $actor, EditionData $edition, string $reason, CarbonImmutable $now): ?PublishedSnapshotData
    {
        $latest = $this->snapshots->newest($edition->id);
        $released = $this->standings->latest($edition->id, StandingView::Released);

        if (! $latest instanceof PublishedSnapshotData || ! $released instanceof StandingsData) {
            return null;
        }

        if ($this->snapshots->lockedNewestVersion($edition->id) !== $latest->version) {
            throw SnapshotConflictException::releasedMeanwhile($edition->id);
        }

        $refreshed = $this->identity->execute($released, $this->departmentsById(), $this->categoryNames());

        return $this->publisher->store($actor, $edition, $refreshed, $now, false, 0, $reason);
    }

    private function deliver(PublishedSnapshotData $snapshot, CarbonImmutable $now): void
    {
        try {
            $this->delivery->deliver($snapshot, 0, $now);
        } catch (SnapshotWriteException $snapshotWriteException) {
            $this->exceptions->report($snapshotWriteException);
        }
    }

    /**
     * @return array<int, DepartmentData>
     */
    private function departmentsById(): array
    {
        $byId = [];

        foreach ($this->departments->all() as $department) {
            $byId[$department->id] = $department;
        }

        return $byId;
    }

    /**
     * @return array<int, string>
     */
    private function categoryNames(): array
    {
        $names = [];

        foreach ($this->categories->all() as $category) {
            $names[$category->id] = $category->name;
        }

        return $names;
    }
}
