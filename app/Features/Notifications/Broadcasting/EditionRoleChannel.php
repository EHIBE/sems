<?php

declare(strict_types=1);

namespace App\Features\Notifications\Broadcasting;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\Role;

abstract readonly class EditionRoleChannel
{
    public function __construct(private CurrentEdition $editions) {}

    public function join(?object $user, int|string $edition): bool
    {
        $editionId = ChannelName::id($edition);

        if ($editionId === null || ! $user instanceof Actor) {
            return false;
        }

        if (! $user->toActorData()->hasRole($this->role())) {
            return false;
        }

        return $this->editions->find($editionId) instanceof EditionData;
    }

    abstract protected function role(): Role;
}
