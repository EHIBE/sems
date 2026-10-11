<?php

declare(strict_types=1);

namespace App\Features\Directory\Tests\Support;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;

final readonly class FakeActor implements Actor
{
    public function __construct(private ActorData $data) {}

    public static function withRole(Role $role): self
    {
        return new self(new ActorData(ActorKind::User, 1, $role, 'Test actor'));
    }

    public static function judge(): self
    {
        return new self(new ActorData(ActorKind::Judge, 1, null, 'Test judge'));
    }

    public function toActorData(): ActorData
    {
        return $this->data;
    }
}
