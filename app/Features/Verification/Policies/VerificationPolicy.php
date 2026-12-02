<?php

declare(strict_types=1);

namespace App\Features\Verification\Policies;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;

final readonly class VerificationPolicy
{
    public function __construct(private VerificationAccess $access) {}

    public function viewAny(Actor|ActorData $actor): bool
    {
        return $this->access->canViewDecisions($this->access->data($actor));
    }

    public function view(Actor|ActorData $actor): bool
    {
        return $this->access->canViewDecisions($this->access->data($actor));
    }

    public function review(Actor|ActorData $actor): bool
    {
        return $this->access->isTabulator($this->access->data($actor));
    }

    public function open(Actor|ActorData $actor): bool
    {
        return $this->access->isTabulator($this->access->data($actor));
    }

    public function release(Actor|ActorData $actor): bool
    {
        return $this->access->isTabulator($this->access->data($actor));
    }

    public function approve(Actor|ActorData $actor): bool
    {
        return $this->access->isTabulator($this->access->data($actor));
    }

    public function correct(Actor|ActorData $actor): bool
    {
        return $this->access->isTabulator($this->access->data($actor));
    }

    public function reject(Actor|ActorData $actor): bool
    {
        return $this->access->isTabulator($this->access->data($actor));
    }

    public function lock(Actor|ActorData $actor): bool
    {
        return $this->access->isTabulator($this->access->data($actor));
    }

    public function reopen(Actor|ActorData $actor): bool
    {
        return $this->access->isTabulator($this->access->data($actor));
    }

    public function openTiebreaker(Actor|ActorData $actor): bool
    {
        return $this->access->isTabulator($this->access->data($actor));
    }

    public function discard(Actor|ActorData $actor): bool
    {
        return $this->access->isTabulator($this->access->data($actor));
    }

    public function waivePhotos(Actor|ActorData $actor): bool
    {
        return $this->access->isTabulator($this->access->data($actor));
    }

    public function note(Actor|ActorData $actor): bool
    {
        return $this->access->isTabulator($this->access->data($actor));
    }

    public function expireClaims(Actor|ActorData $actor): bool
    {
        return $this->access->isSystem($this->access->data($actor));
    }

    public function recordSuperseded(Actor|ActorData $actor): bool
    {
        return $this->access->isSystem($this->access->data($actor));
    }

    public function checkQueueAge(Actor|ActorData $actor): bool
    {
        return $this->access->isSystem($this->access->data($actor));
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

    public function reorder(): bool
    {
        return false;
    }
}
