<?php

declare(strict_types=1);

namespace App\Features\Judging\Policies;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;

final readonly class JudgingSetupPolicy
{
    public function __construct(private JudgingAccess $access) {}

    public function viewAny(Actor|ActorData $actor): bool
    {
        return $this->access->canViewProgress($this->access->data($actor));
    }

    public function view(Actor|ActorData $actor): bool
    {
        return $this->access->canViewProgress($this->access->data($actor));
    }

    public function update(Actor|ActorData $actor): bool
    {
        return $this->access->canManageSetup($this->access->data($actor));
    }

    public function manageSetup(Actor|ActorData $actor): bool
    {
        return $this->access->canManageSetup($this->access->data($actor));
    }

    public function resetTools(Actor|ActorData $actor): bool
    {
        return $this->access->canUseResetTools($this->access->data($actor));
    }

    public function requestUnlock(Actor|ActorData $actor): bool
    {
        return $this->access->canRequestUnlock($this->access->data($actor));
    }

    public function unlock(Actor|ActorData $actor): bool
    {
        return $this->access->canUnlock($this->access->data($actor));
    }

    public function enterScores(Actor|ActorData $actor): bool
    {
        return $this->access->canEnterScores($this->access->data($actor));
    }

    public function answerRequest(Actor|ActorData $actor): bool
    {
        return $this->access->canAnswerRequest($this->access->data($actor));
    }

    public function score(Actor|ActorData $actor): bool
    {
        return $this->access->canScore($this->access->data($actor));
    }

    public function tabulate(Actor|ActorData $actor): bool
    {
        return $this->access->isSystem($this->access->data($actor));
    }

    public function createSetup(Actor|ActorData $actor): bool
    {
        return $this->access->isSystem($this->access->data($actor));
    }

    public function create(): bool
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
