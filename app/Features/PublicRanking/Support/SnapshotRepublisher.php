<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Support;

use App\Features\Directory\Contracts\CategoryList;
use App\Features\Directory\Contracts\TeamList;
use App\Features\Directory\DTOs\TeamData;
use App\Features\Editions\DTOs\EditionData;
use App\Features\PublicRanking\Actions\Engines\RefreshDirectoryIdentity;
use App\Features\PublicRanking\DTOs\PublishedSnapshotData;
use App\Features\PublicRanking\Exceptions\SnapshotConflictException;
use App\Features\PublicRanking\Exceptions\SnapshotWriteException;
use App\Features\PublicRanking\Models\Queries\PublicSnapshotLocator;
use App\Features\Standings\Contracts\StandingsQuery;
use App\Features\Standings\DTOs\StandingsData;
use App\Features\Standings\Enums\StandingView;
use App\Shared\Authorization\ActorData;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\Connection;

final readonly class SnapshotRepublisher
{
    public function __construct(
        private PublicSnapshotLocator $snapshots,
        private StandingsQuery $standings,
        private TeamList $teams,
        private CategoryList $categories,
        private RefreshDirectoryIdentity $identity,
        private SnapshotPublisher $publisher,
        private SnapshotDelivery $delivery,
        private SnapshotFile $file,
        private Connection $database,
        private ExceptionHandler $exceptions,
    ) {}

    public function republish(ActorData $actor, EditionData $edition, string $reason, CarbonImmutable $now, bool $withdrawFileOnFailure = false): ?PublishedSnapshotData
    {
        $latest = $this->snapshots->newest($edition->id);
        $released = $this->standings->latest($edition->id, StandingView::Released);

        if (! $latest instanceof PublishedSnapshotData || ! $released instanceof StandingsData) {
            return null;
        }

        if ($this->snapshots->lockedNewestVersion($edition->id) !== $latest->version) {
            throw SnapshotConflictException::releasedMeanwhile($edition->id);
        }

        $refreshed = $this->identity->execute($released, $this->teamsById(), $this->categoryNames());
        $snapshot = $this->publisher->store($actor, $edition, $refreshed, $now, ($latest->payload['final'] ?? false) === true, 0, $reason);

        $this->database->afterCommit(fn () => $this->deliver($snapshot, $now, $withdrawFileOnFailure));

        return $snapshot;
    }

    private function deliver(PublishedSnapshotData $snapshot, CarbonImmutable $now, bool $withdrawFileOnFailure): void
    {
        try {
            $this->delivery->deliver($snapshot, 0, $now);
        } catch (SnapshotWriteException $snapshotWriteException) {
            $this->exceptions->report($snapshotWriteException);

            if ($withdrawFileOnFailure) {
                $this->withdrawFile();
            }
        }
    }

    private function withdrawFile(): void
    {
        try {
            $this->file->remove();
        } catch (SnapshotWriteException $snapshotWriteException) {
            $this->exceptions->report($snapshotWriteException);
        }
    }

    /**
     * @return array<int, TeamData>
     */
    private function teamsById(): array
    {
        $byId = [];

        foreach ($this->teams->all() as $team) {
            $byId[$team->id] = $team;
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
