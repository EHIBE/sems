<?php

declare(strict_types=1);

namespace App\Features\Settings\Policies;

use App\Features\Settings\Enums\SettingGroup;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;

final class SettingPolicy
{
    public function view(Actor|ActorData $actor, SettingGroup $group): bool
    {
        return $this->isEditor($actor, $group);
    }

    public function update(Actor|ActorData $actor, SettingGroup $group): bool
    {
        return $this->isEditor($actor, $group);
    }

    private function isEditor(Actor|ActorData $actor, SettingGroup $group): bool
    {
        $data = $actor instanceof Actor ? $actor->toActorData() : $actor;

        return $data->hasRole(...$group->editors());
    }
}
