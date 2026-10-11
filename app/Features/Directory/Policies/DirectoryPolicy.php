<?php

declare(strict_types=1);

namespace App\Features\Directory\Policies;

use App\Shared\Authorization\Actor;

abstract class DirectoryPolicy
{
    public function __construct(private readonly DirectoryAccess $access) {}

    public function viewAny(Actor $actor): bool
    {
        return $this->access->canRead($actor->toActorData());
    }

    public function view(Actor $actor): bool
    {
        return $this->access->canRead($actor->toActorData());
    }

    public function create(Actor $actor): bool
    {
        return $this->access->canManage($actor->toActorData());
    }

    public function update(Actor $actor): bool
    {
        return $this->access->canManage($actor->toActorData());
    }

    public function delete(Actor $actor): bool
    {
        return $this->access->canManage($actor->toActorData());
    }

    public function deleteAny(Actor $actor): bool
    {
        return $this->access->canManage($actor->toActorData());
    }

    public function restore(Actor $actor): bool
    {
        return false;
    }

    public function restoreAny(Actor $actor): bool
    {
        return false;
    }

    public function forceDelete(Actor $actor): bool
    {
        return false;
    }

    public function forceDeleteAny(Actor $actor): bool
    {
        return false;
    }

    public function replicate(Actor $actor): bool
    {
        return false;
    }

    public function reorder(Actor $actor): bool
    {
        return false;
    }
}
