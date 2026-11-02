<?php

declare(strict_types=1);

namespace App\Features\Editions\Policies;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;

final class OverallScoringPolicy
{
    public const string MANAGE_ABILITY = 'editions.overall_scoring.manage';

    public function viewAny(Actor|ActorData $actor): bool
    {
        return $this->data($actor)->hasRole(Role::JpgAdmin, Role::SsgOfficer, Role::CoaMember, Role::TvpStaff);
    }

    public function view(Actor|ActorData $actor): bool
    {
        return $this->viewAny($actor);
    }

    public function update(Actor|ActorData $actor): bool
    {
        return $this->data($actor)->hasRole(Role::SsgOfficer);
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

    private function data(Actor|ActorData $actor): ActorData
    {
        return $actor instanceof Actor ? $actor->toActorData() : $actor;
    }
}
