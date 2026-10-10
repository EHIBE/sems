<?php

declare(strict_types=1);

namespace App\Features\Judging\Policies;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;

final readonly class UnlockRequestPolicy
{
    public function __construct(private JudgingAccess $access) {}

    public function viewAny(Actor|ActorData $actor): bool
    {
        return $this->access->canViewUnlockRequests($this->access->data($actor));
    }

    public function view(Actor|ActorData $actor): bool
    {
        return $this->access->canViewUnlockRequests($this->access->data($actor));
    }

    public function create(Actor|ActorData $actor): bool
    {
        return $this->access->canRequestUnlock($this->access->data($actor));
    }

    public function update(Actor|ActorData $actor): bool
    {
        return $this->access->canAnswerRequest($this->access->data($actor));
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
