<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Policies;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;

final readonly class PublishedSnapshotPolicy
{
    public function __construct(private PublicRankingAccess $access) {}

    public function release(Actor|ActorData $actor): bool
    {
        return $this->access->canRelease($this->access->data($actor));
    }

    public function viewReleaseStatus(Actor|ActorData $actor): bool
    {
        return $this->access->canViewReleaseStatus($this->access->data($actor));
    }

    public function viewUpcomingReleases(Actor|ActorData $actor): bool
    {
        return $this->access->canViewUpcomingReleases($this->access->data($actor));
    }

    public function curtain(Actor|ActorData $actor): bool
    {
        return $this->access->canCurtain($this->access->data($actor));
    }

    public function reveal(Actor|ActorData $actor): bool
    {
        return $this->access->canReveal($this->access->data($actor));
    }

    public function create(): bool
    {
        return false;
    }

    public function update(): bool
    {
        return false;
    }

    public function delete(): bool
    {
        return false;
    }
}
