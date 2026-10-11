<?php

declare(strict_types=1);

namespace App\Features\Judging\Policies;

use App\Features\Judging\Models\Judge;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;

final readonly class JudgePolicy
{
    public function __construct(private JudgingAccess $access) {}

    public function viewAny(Actor|ActorData $actor): bool
    {
        return $this->access->canViewJudgeRecords($this->access->data($actor));
    }

    public function view(Actor|ActorData $actor, ?Judge $judge = null): bool
    {
        $data = $this->access->data($actor);

        if ($this->access->canViewJudgeRecords($data)) {
            return true;
        }

        return $judge instanceof Judge && $data->kind === ActorKind::Judge && $data->id === $judge->id;
    }

    public function create(Actor|ActorData $actor): bool
    {
        return $this->access->canManageSetup($this->access->data($actor));
    }

    public function update(Actor|ActorData $actor): bool
    {
        return $this->access->canManageSetup($this->access->data($actor));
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
