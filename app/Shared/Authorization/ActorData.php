<?php

declare(strict_types=1);

namespace App\Shared\Authorization;

final readonly class ActorData
{
    public function __construct(
        public ActorKind $kind,
        public ?int $id,
        public ?Role $role,
        public string $name,
    ) {}

    public static function system(): self
    {
        return new self(ActorKind::System, null, null, 'System');
    }

    public function hasRole(Role ...$roles): bool
    {
        return $this->kind === ActorKind::User
            && $this->role instanceof Role
            && (in_array($this->role, $roles, true) || ($this->role === Role::SuperAdmin && in_array(Role::Admin, $roles, true)));
    }
}
