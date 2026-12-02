<?php

declare(strict_types=1);

namespace App\Features\Submissions\Policies;

use App\Features\Submissions\Models\ResultVersion;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;

final readonly class ResultVersionPolicy
{
    public function __construct(private SubmissionsAccess $access) {}

    public function viewAny(Actor|ActorData $actor): bool
    {
        return $this->access->isStaff($this->access->data($actor));
    }

    public function view(Actor|ActorData $actor, ?ResultVersion $version = null): bool
    {
        $data = $this->access->data($actor);

        if ($this->access->isStaff($data)) {
            return true;
        }

        if (! $this->access->isVolunteer($data)) {
            return false;
        }

        return ! $version instanceof ResultVersion || $version->isOwnedBy((int) $data->id);
    }

    public function viewOwn(Actor|ActorData $actor): bool
    {
        return $this->access->isVolunteer($this->access->data($actor));
    }

    public function viewEvent(Actor|ActorData $actor): bool
    {
        return $this->access->isVolunteer($this->access->data($actor));
    }

    public function submit(Actor|ActorData $actor): bool
    {
        return $this->access->isVolunteerOrSystem($this->access->data($actor));
    }

    public function edit(Actor|ActorData $actor): bool
    {
        return $this->access->isVolunteer($this->access->data($actor));
    }

    public function transition(Actor|ActorData $actor): bool
    {
        return $this->access->isTabulatorOrSystem($this->access->data($actor));
    }

    public function enterSegmentScores(Actor|ActorData $actor): bool
    {
        return $this->access->data($actor)->hasRole(Role::Tabulator);
    }

    public function revise(Actor|ActorData $actor): bool
    {
        return $this->access->isTabulatorOrSystem($this->access->data($actor));
    }

    public function markPublished(Actor|ActorData $actor): bool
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
