<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Policies;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;

final readonly class SlidePolicy
{
    public function __construct(private PublicRankingAccess $access) {}

    public function manage(Actor|ActorData $actor): bool
    {
        return $this->access->canManageSlides($this->access->data($actor));
    }

    public function viewAny(Actor|ActorData $actor): bool
    {
        return $this->manage($actor);
    }

    public function view(Actor|ActorData $actor): bool
    {
        return $this->manage($actor);
    }

    public function create(Actor|ActorData $actor): bool
    {
        return $this->manage($actor);
    }

    public function update(Actor|ActorData $actor): bool
    {
        return $this->manage($actor);
    }

    public function delete(Actor|ActorData $actor): bool
    {
        return $this->manage($actor);
    }

    public function reorder(Actor|ActorData $actor): bool
    {
        return $this->manage($actor);
    }

    public function deleteAny(): bool
    {
        return false;
    }

    public function restore(): bool
    {
        return false;
    }

    public function restoreAny(): bool
    {
        return false;
    }

    public function forceDelete(): bool
    {
        return false;
    }

    public function forceDeleteAny(): bool
    {
        return false;
    }

    public function replicate(): bool
    {
        return false;
    }
}
